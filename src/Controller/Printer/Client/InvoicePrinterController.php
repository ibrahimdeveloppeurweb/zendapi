<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\InvoiceRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/invoice")
 */
class InvoicePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $invoiceRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        InvoiceRepository $invoiceRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_invoice", methods={"GET"}, 
     * options={"description"="Imprimer la liste des facture en fonction de leur type", "permission"="INVOICE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $invoices = $this->invoiceRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $title = null;
            if ($data->type === Invoice::TYPE['ENTREE']) {
                $title = "LISTE DES FACTURES D'ENTRÉES";
            } elseif ($data->type === Invoice::TYPE['PENALITE']) {
                $title = "LISTE DES FACTURES DE PENALITÉ";
            } elseif ($data->type === Invoice::TYPE['AUTRE']) {
                $title = "LISTE DES FACTURES";
            } elseif ($data->type === Invoice::TYPE['RESILIATION']) {
                $title = "LISTE DES FACTURES DE RÉSILIATION";
            } elseif ($data->type === Invoice::TYPE['RENOUVELLEMENT']) {
                $title = "LISTE DES FACTURES DE RENOUVELLEMENT";
            }
            $html = $this->renderView('printer/client/invoice/index.html.twig', [
                'title' => $title,
                'entete' => $title,
                'invoices' => $invoices,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_invoice", methods={"GET"}, 
     * options={"description"="Imprimer du détail de facture en fonction de leur type", "permission"="INVOICE:PRINTER:SHOW"},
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
            $invoice = $this->invoiceRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $invoice && $invoice->getQrCode() ? $invoice->getQrCode()->getNom() : null;
            $title = null;
            $libmonth = [];
            if ($invoice && $invoice->getContract() && $invoice->getContract()->getRents() && count($invoice->getContract()->getRents()) > 0) {
                foreach ($invoice->getContract()->getRents() as $rent) {
                    if ($rent->getType() === 'AVANCE') {
                        $libmonth[] = $rent->getMois();
                    }
                }
            }
            // Supprimer "Loyer de" pour ne garder que le mois et l'année
            $cleanedMonths = [];
            foreach ($libmonth as $item) {
                $cleanedMonths[] = trim(str_replace('Loyer de', '', $item));
            }
            if ($invoice->getType() === Invoice::TYPE['ENTREE']) {
                $title = "FACTURE D'ENTRÉE N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['PENALITE']) {
                $title = "FACTURE DE PENALITÉ N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['AUTRE']) {
                // $title = "FACTURE N° " . $invoice->getCode();
                $title = "FACTURE " . $invoice->getLibelle() . " N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['RESILIATION']) {
                $title = "FACTURE DE RÉSILIATION N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['RENOUVELLEMENT']) {
                $title = "FACTURE DE RENOUVELLEMENT N° " . $invoice->getCode();
            } elseif ($invoice->getType() === Invoice::TYPE['COURT-TERME']) {
                $title = "FACTURE N° " . $invoice->getCode();
            }
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $html = $this->renderView('printer/client/invoice/find.html.twig', [
                'title' => $title,
                'entete' => $title,
                'invoice' => $invoice,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'cleanedMonths' => $cleanedMonths,
                'type' => $invoice->getType(),
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
