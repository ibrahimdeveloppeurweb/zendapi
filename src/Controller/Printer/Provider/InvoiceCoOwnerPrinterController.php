<?php

namespace App\Controller\Printer\Provider;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\QuoteRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Provider\InvoiceCoOwnerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Provider\InvoiceCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * @Route("/printer/agency/invoicecoowner")
 */
class InvoiceCoOwnerPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $invoiceCoOwnerRepository;
    
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository,
        SettingRepository $settingRepository,
        InvoiceCoOwnerRepository $invoiceCoOwnerRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->invoiceCoOwnerRepository = $invoiceCoOwnerRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_invoice_co_owner", methods={"GET"}, 
     * options={"description"="Imprimer la liste des factures copropriétaire", "permission"="INVOICE:CO:OWNER:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $invoices = $this->invoiceCoOwnerRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            
            $html = $this->renderView('printer/provider/invoice-co-owner/index.html.twig', [
                'title' => "LISTE DES FACTURES COPROPRIÉTAIRE",
                'entete' => "LISTE DES FACTURES COPROPRIÉTAIRE",
                'invoices' => $invoices,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'trustee' => $trustee,
            ]);
            
            return $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_invoice_co_owner", methods={"GET"}, 
     * options={"description"="Imprimer le détail de la facture copropriétaire", "permission"="INVOICE:CO:OWNER:PRINTER:SHOW"},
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
            $invoice = $this->invoiceCoOwnerRepository->findOneByUuid($data->uuid);
            
            if (!$invoice) {
                throw new ExceptionApi("Facture non trouvée", 404);
            }
            
            $qrcode = $invoice && $invoice->getQrCode() ? $invoice->getQrCode()->getNom() : null;
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $trustee = $trustee ? $trustee : ($invoice->getTrustee() ? $invoice->getTrustee() : null);
           
            // Génération du QR Code si nécessaire
            // $qrLink = $this->qrCodeService->qr_code('https://syndic-api.zenapi.net' . '/printer/agency/invoicecoowner/' . $data->agencyKey . '/' . $data->userKey . '/' . $data->uuid, $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/provider/invoice-co-owner/find.html.twig', [
                'title' => "FACTURE COPROPRIÉTAIRE N° " . $invoice->getCode(),
                'entete' => "FACTURE COPROPRIÉTAIRE N° " . $invoice->getCode(),
                'types' => "Facture",
                'invoice' => $invoice,
                'qrcode' => $qrcode,
                // 'qrLink' => $qrLink,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'trustee' => $trustee,
            ]);
            
            // SOLUTION: Générer le PDF directement ici pour éviter les problèmes de buffer
            // Nettoyer tous les buffers de sortie
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            $option = new Options();
            $option->set('defaultFont', 'Arial');
            $option->setIsRemoteEnabled(true);
            $option->set('isHtml5ParserEnabled', true);
            
            $dompdf = new Dompdf($option);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            // Ajouter la numérotation des pages
            $font = $dompdf->getFontMetrics()->getFont("Verdana", "");
            $dompdf->getCanvas()->page_text(530, 10, "{PAGE_NUM} / {PAGE_COUNT}", $font, 9, array(0, 0, 0));
            
            // Obtenir le contenu du PDF
            $output = $dompdf->output();
            
            // Créer la réponse
            $response = new Response($output);
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition', 'inline; filename="facture-copro-' . $invoice->getCode() . '.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;
            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF facture copropriétaire: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }
}