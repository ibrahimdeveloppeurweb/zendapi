<?php

namespace App\Controller\Printer\Client;

use App\Entity\Client\Invoice;
use App\Utils\Printer;
use App\Utils\Convertir;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\InvoiceRepaymentRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("printer/agency/repayment/invoice")
 */
class InvoiceRepaymentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $invoiceRepaymentRepository;

    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        InvoiceRepaymentRepository $invoiceRepaymentRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->invoiceRepaymentRepository = $invoiceRepaymentRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_invoive_repayment", methods={"GET"}, 
     * options={"description"="Imprimer du détail de reversements", "permission"="REPAYMENT:INVOICE:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);

            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $invoice = $this->invoiceRepaymentRepository->findOneByUuid($data->uuid);
            /*
            * @var \App\Entity\Client\Repayment $repayment
            */
            $repayment = $invoice->getRepayment();
            $setting = $this->settingRepository->findOneByAgency($agency);

            $mandate = $repayment->getHouse()->getMandate();

            // ✅ AGRÉGATION DES DONNÉES AVEC RECALCUL DE LA COMMISSION (sans caution)

            // 1. Totaux des factures incluses (pour affichage détaillé)
            $totalPaye = 0;
            $totalLoyerNet = 0;
            $totalLoyerBrut = 0;
            $totalCharges = 0;
            $totalChargesPrelevees = 0;
            $totalCaution = 0;
            $totalCommission = 0;
            $totalTvaCom = 0;
            $totalImpot = 0;
            $charges = 0;
            $recetteTotale = 0;
            $totalLoyerSansCaution = 0; // Pour calculer la commission sans la caution

            foreach ($repayment->getOptionInvoiceRepayments() as $option) {
                $invoiceOption = $option->getInvoice();
                $contract = $invoiceOption->getContract();

                // Loyer: $option->getLoyer() contient déjà le loyer SANS caution
                // (calculé dans RepaymentManager.getBaseAmounts)
                $loyerNet = $option->getLoyer();
                $totalLoyerNet += $loyerNet;
                $totalLoyerSansCaution += $loyerNet;

                // Charges selon le type de facture
                if ($invoiceOption->getType() === Invoice::TYPE["ENTREE"]) {
                    $charges = $contract->getCharge() * $contract->getMoisAvance();
                } else {
                    $charges = $contract->getCharge();
                }
                $totalCharges += $charges;

                // Caution: prendre depuis l'option (déjà calculée lors de la création du reversement)
                $caution = $option->getCaution();
                $totalCaution += $caution;

                // Loyer brut = loyer + charges
                $loyerBrut = $loyerNet + $charges;
                $totalLoyerBrut += $loyerBrut;

                if ($mandate->getCharge() === 'AGENCE') {
                    $chargesPrelevees = min(max($charges, 0), $charges);
                    $totalChargesPrelevees += $chargesPrelevees;
                }

                // Montant payé = loyer (sans caution)
                $totalPaye += $loyerNet;

                // TVA (déjà calculée)
                $totalTvaCom += $option->getTva();

                // Impôt (déjà calculé)
                $totalImpot += $option->getImpot();
            }

            // Recalculer la commission sur le loyer SANS caution
            $tauxCommission = $mandate->getCommission();
            if ($mandate->getFacturation() === 'PRC') {
                $totalCommission = round(($totalLoyerSansCaution * $tauxCommission) / 100);
            } else {
                // Mode MTN: commission fixe
                $totalCommission = $tauxCommission;
            }

            // 2. Commission avec TVA (recalculer la TVA sur la nouvelle commission)
            $commission = $totalCommission;

            // Recalculer la TVA sur la commission (sans caution)
            $tvaCom = 0;
            if ($mandate->getTaxeCommission() === 'OUI') {
                $prcTva = $setting ? $setting->getTva() : 18;
                $tvaCom = round(($commission * $prcTva) / 100);
            }

            if ($mandate->getTaxeCommission() === 'OUI' && $mandate->getTvaCommissionCharge() === 'AGENCE') {
                $commissionAvecTva = $commission; // TVA déjà incluse
            } else {
                $commissionAvecTva = $commission + $tvaCom;
            }

            // 3. Impôt foncier (depuis Repayment)
            $impot = $repayment->getImpot();
            $shouldApplyImpot = $impot > 0;

            $impotDetails = [
                'montant' => $impot,
                'periodicite' => $mandate->getPeriodicite(),
                'shouldApply' => $shouldApplyImpot,
            ];

            // 4. Dépenses diverses (depuis Repayment)
            $montantSpents = 0;
            if ($repayment->getSpents() && count($repayment->getSpents()) > 0) {
                foreach ($repayment->getSpents() as $spent) {
                    $montantSpents += $spent->getMontant();
                }
            }

            // 4b. Dépenses propriétaire (Withdrawlls)
            $montantWithdrawlls = 0;
            if ($repayment->getWithdrawlls() && count($repayment->getWithdrawlls()) > 0) {
                foreach ($repayment->getWithdrawlls() as $withdrawll) {
                    $montantWithdrawlls += $withdrawll->getMontant();
                }
            }

            // 5. Financements (depuis Repayment)
            $montantFinancements = 0;
            if ($repayment->getOptionFundings() && count($repayment->getOptionFundings()) > 0) {
                foreach ($repayment->getOptionFundings() as $optionFunding) {
                    $montantFinancements += $optionFunding->getMensualite();
                }
            }

            // 6. Options personnalisées (depuis InvoiceRepayment)
            $montantOptions = 0;
            if ($invoice->getOptions() && count($invoice->getOptions()) > 0) {
                foreach ($invoice->getOptions() as $option) {
                    $montantOptions += $option->getTotal();
                }
            }

            // ✅ 7. MONTANTS FINAUX

            // Montant brut des recettes (loyers SEULEMENT, SANS la caution)
            // ⚠️ La caution est affichée séparément, pas incluse dans les recettes de loyer
            $totalRecettes = $totalLoyerSansCaution;

            // Total des dépenses (utiliser la commission recalculée sans caution)
            // Inclure: impôt + commission + dépenses agence + dépenses propriétaire + financements + options
            $totalDepenses = $repayment->getImpot() + $commission + $montantSpents + $montantWithdrawlls + $montantFinancements + $montantOptions;

            // Ajouter TVA si à charge du propriétaire
            if ($mandate->getTaxeCommission() === 'OUI' && $mandate->getTvaCommissionCharge() === 'PROPRIETAIRE') {
                $totalDepenses += $tvaCom;
            }

            // ✅ NET À PAYER (recalculer: recettes totales - dépenses)
            // Recettes totales = loyer sans caution + caution
            $netAPayer = ($totalRecettes + $totalCaution) - $totalDepenses;

            // Conversion en lettres
            $lettre = new Convertir();
            $payeEnLettres = $lettre->ConvNumberLetter($netAPayer, 1, 0) . " FCFA";

            // Signature
            $signPath = $agency && $agency->getSetting() && $agency->getSetting()->getSignature()
                ? $agency->getSetting()->getSignature()->getPhotoSrc()
                : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);

            $html = $this->renderView('printer/client/invoice-repayment/find_new.html.twig', [
                'title' => "FACTURE DU REVERSEMENT N° " . $repayment->getCode(),
                'entete' => "FACTURE DU REVERSEMENT N° " . $repayment->getCode(),
                'invoice' => $invoice,
                'repayment' => $repayment,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'mandate' => $mandate,

                // ✅ TOTAUX AGRÉGÉS
                'totalPaye' => $totalPaye,
                'totalLoyerNet' => $totalLoyerNet,
                'totalLoyerBrut' => $totalLoyerBrut,
                'totalCharges' => $totalCharges,
                'totalChargesPrelevees' => $totalChargesPrelevees,
                'totalCaution' => $totalCaution,
                'totalRecettes' => $totalRecettes,
                'totalDepenses' => $totalDepenses,

                // Commission et TVA
                'commission' => $commission,
                'commissionAvecTva' => $commissionAvecTva,
                'tauxCommission' => $mandate->getCommission(),
                'tvaCom' => $tvaCom,

                // Impôt
                'impot' => $impot,
                'impotDetails' => $impotDetails,
                'shouldApplyImpot' => $shouldApplyImpot,

                // Autres dépenses
                'montantSpents' => $montantSpents,
                'montantWithdrawlls' => $montantWithdrawlls,
                'montantFinancements' => $montantFinancements,
                'montantOptions' => $montantOptions,

                // ✅ NET À PAYER (depuis Repayment)
                'netAPayer' => $netAPayer,
                'payeEnLettres' => $payeEnLettres,
            ]);

            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
