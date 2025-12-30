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
 * @Route("/printer/agency/invoiceco")
 */
class InvoiceCoPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $invoiceCoRepository;
    
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository,
        SettingRepository $settingRepository,
        InvoiceCoRepository $invoiceCoRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->invoiceCoRepository = $invoiceCoRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_invoice_co", methods={"GET"}, 
     * options={"description"="Imprimer la liste des factures", "permission"="INVOICE:CO:PRINTER:LIST"})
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
            $invoices = $this->invoiceCoRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            
            $html = $this->renderView('printer/provider/invoice-co/index.html.twig', [
                'title' => "LISTE DES FACTURES",
                'entete' => "LISTE DES FACTURES",
                'invoices' => $invoices,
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
            $dompdf->setPaper('A4', 'landscape'); // Mode paysage pour la liste
            $dompdf->render();
            
            // Ajouter la numérotation des pages
            $font = $dompdf->getFontMetrics()->getFont("Verdana", "");
            $dompdf->getCanvas()->page_text(750, 10, "{PAGE_NUM} / {PAGE_COUNT}", $font, 9, array(0, 0, 0));
            
            // Obtenir le contenu du PDF
            $output = $dompdf->output();
            
            // Créer la réponse
            $response = new Response($output);
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition', 'inline; filename="liste-factures.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;
            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF liste factures: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_invoice_co", methods={"GET"}, 
     * options={"description"="Imprimer du détail de facture", "permission"="INVOICE:CO:PRINTER:SHOW"},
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
            $invoice = $this->invoiceCoRepository->findOneByUuid($data->uuid);
            
            if (!$invoice) {
                throw new ExceptionApi("Facture non trouvée", 404);
            }
            
            $qrcode = $invoice && $invoice->getQrCode() ? $invoice->getQrCode()->getNom() : null;
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $trustee = $trustee ? $trustee : ($invoice->getTrustee() ? $invoice->getTrustee() : null);
            
            // $qrLink = $this->qrCodeService->qr_code('https://syndic-api.zenapi.net' . '/printer/agency/invoiceco/' . $data->agencyKey . '/' . $data->userKey . '/' . $data->uuid, $trustee);
            
            $setting = $this->settingRepository->findOneByAgency($agency);
            
            $html = $this->renderView('printer/client/provider/invoice-co/find.html.twig', [
                'title' => "FACTURE N° " . $invoice->getCode(),
                'entete' => "FACTURE N° " . $invoice->getCode(),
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
            $dompdf->setPaper('A4', 'portrait'); // Mode portrait pour le détail
            $dompdf->render();
            
            // Ajouter la numérotation des pages
            $font = $dompdf->getFontMetrics()->getFont("Verdana", "");
            $dompdf->getCanvas()->page_text(530, 10, "{PAGE_NUM} / {PAGE_COUNT}", $font, 9, array(0, 0, 0));
            
            // Obtenir le contenu du PDF
            $output = $dompdf->output();
            
            // Créer la réponse
            $response = new Response($output);
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition', 'inline; filename="facture-' . $invoice->getCode() . '.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;
            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF facture: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }
}