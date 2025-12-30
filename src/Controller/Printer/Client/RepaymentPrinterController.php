<?php

namespace App\Controller\Printer\Client;

use App\Entity\Client\Invoice;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("printer/agency/repayment")
 */
class RepaymentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $houseRepository;
    private $agencyRepository;
    private $settingRepository;
    private $repaymentRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        HouseRepository $houseRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        RepaymentRepository $repaymentRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->houseRepository = $houseRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->repaymentRepository = $repaymentRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}",
     * name="index_printers_repayment", methods={"GET"},
     * options={"description"="Imprimer la liste des reversements", "permission"="REPAYMENT:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $repayments = $this->repaymentRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/repayment/index.html.twig', [
                'title' => "LISTE DES REVERSEMENTS",
                'entete' => "LISTE DES REVERSEMENTS",
                'repayments' => $repayments,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_repayment", methods={"GET"},
     * options={"description"="Imprimer du détail de reversements", "permission"="REPAYMENT:PRINTER:SHOW"},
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
            $repayment = $this->repaymentRepository->findOneByUuid($data->uuid);
            $house = $this->houseRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $array = [];
            $net = 0;

            $total = 0;
            $totalCaution = 0; // Total des cautions (exclues du calcul de commission)

            $tempArrieres = [];
            // dd(count($repayment->getOptionInvoiceRepayments()));

            foreach ($repayment->getOptionInvoiceRepayments() as $option) {
                $charges = 0;
                foreach($repayment->getHouse()->getRentals() as $rental) {
                    // $charges += $rental->getCharge();
                    $charges = $rental->getCharge();
                }
                $rentalO = $option->getInvoice()->getContract()->getRental();
                $contract = $option->getInvoice()->getContract();
                $invoice = $option->getInvoice();
                $charge = $invoice->getType() === Invoice::TYPE["ENTREE"] ? $contract->getCharge() * $contract->getMoisAvance() : $contract->getCharge();

                // Caution: prendre depuis l'option (déjà calculée lors de la création du reversement)
                $caution = $option->getCaution();

                // Loyer: $option->getLoyer() contient déjà le loyer SANS caution
                // (calculé dans RepaymentManager.getBaseAmounts)
                $loyer = $option->getLoyer();

                $array[] = [
                    "porte" => $option->getInvoice()->getContract()->getRental()->getPorte(),
                    "tenant" => $option->getInvoice()->getContract()->getTenant()->getNom(),
                    "tenantContact" => $option->getInvoice()->getContract()->getTenant()->getTelephone(),
                    "libelle" => $option->getInvoice()->getLibelle(),
                    "paye" => $option->getInvoice()->getPaye(),
                    'payeReverse' => $option->getInvoice()->getPayeReverse(),
                    "caution" => $caution,
//                    "paye" => $option->getMontant() + $option->getCommission(),
                    "signPath" => $signPath,
                    'signcheck' => $signcheck,
                    "impaye" => $option->getImpaye(),
                    "spents" => $repayment->getSpents(),
                    "charges" => $charge,
                    "montant" => $option->getMontant(),
                    "loyer" => $loyer,
                    "tenant_impaye" => $option->getInvoice()->getContract()->getTenant()->getImpaye(),
                    'invoice_type' => $invoice->getType(),
                    'caution_reverser' => $contract->getCautionReverser()
                ];


                // Calculer le total des arrières pour cette porte
                $porte = $option->getInvoice()->getContract()->getRental()->getPorte();
                $tempArrieres[$porte] = isset($tempArrieres[$porte]) ? $option->getInvoice()->getContract()->getTenant()->getImpaye() : $option->getInvoice()->getContract()->getTenant()->getImpaye();

                $total += $option->getPaye();

                // Accumuler la caution si elle doit être reversée au propriétaire
                if ($contract->getCautionReverser() !== 'AGENCE') {
                    $totalCaution += $caution;
                }
            }

            // $new = array_reduce($array, function ($result, $element) {
            //     $porte = $element['porte'];
            //     if (!isset($result[$porte])) {
            //         $result[$porte] = [];
            //     }
            //     $result[$porte][] = $element;
            //     return $result;
            // }, []);

            $new = array_map(function($porte, $tenantImpaye) use ($array) {
                return [
                    'porte' => $porte,
                    'elements' => array_filter($array, function($element) use ($porte) {
                        return $element['porte'] == $porte;
                    }),
                    'tenant_impaye' => $tenantImpaye,
                ];
            }, array_keys($tempArrieres), $tempArrieres);

            $taux = $repayment->getType() === 'VENTE' ? $repayment->getPrcCom() : $repayment->getHouse()->getMandate()->getCommission();

            // Calculer la commission sur le total SANS la caution
            $totalSansCaution = $total - $totalCaution;

            // Pour MTN et GRT_LOYER, utiliser la commission totale du reversement
            // Pour PRC, calculer sur le pourcentage
            $mandate = $repayment->getHouse()->getMandate();
            if ($mandate && $mandate->getFacturation() !== 'PRC') {
                // Mode MTN ou GRT_LOYER : utiliser la commission totale stockée dans le reversement
                $commission = $repayment->getCommission();
            } else {
                // Mode PRC : calculer sur le pourcentage
                $commission = (($totalSansCaution * $taux) / 100);
            }

            // Net = total payé - commission (la caution n'est pas soumise à commission)
            $net = $total - $commission;

            if ($repayment->getSpents() && count($repayment->getSpents()) > 0) {
                foreach ($repayment->getSpents() as $spent) {
                    $net -= $spent->getMontant();
                }
            }

            if ($repayment->getWithdrawlls() && count($repayment->getWithdrawlls()) > 0) {
                foreach ($repayment->getWithdrawlls() as $withdrawll) {
                    $net -= $withdrawll->getMontant();
                }
            }

            if ($repayment->getOptionFundings() && count($repayment->getOptionFundings()) > 0) {
                foreach ($repayment->getOptionFundings() as $optionFunding) {
                    $net -= $optionFunding->getMensualite();
                }
            }

            if ($repayment->getOptions() && count($repayment->getOptions()) > 0) {
                foreach ($repayment->getOptions() as $option) {
                    $net -= $option->getTotal();
                }
            }


            $html = $this->renderView('printer/client/repayment/find_new.html.twig', [
                'title' => "DECOMPTE PROPRIETAIRE N° ".$repayment->getCode(),
                'entete' => "DECOMPTE PROPRIETAIRE N° ".$repayment->getCode(),
                'repayment' => $repayment,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD'=> $repayment->getDateD(),
                'dateF'=> $repayment->getDateF(),
                'new' => $new,
                'commission' => $commission,
                'net' => $net,
                'taux' => $taux,
                'totalCaution' => $totalCaution,
                'totalSansCaution' => $totalSansCaution,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}