<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\QuoteRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * @Route("/printer/agency/quote")
 */
class QuotePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $quoteRepository;
    private $agencyRepository;
    private $settingRepository;
    
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        QuoteRepository $quoteRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->quoteRepository = $quoteRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_quote", methods={"GET"}, 
     * options={"description"="Imprimer la liste des devis", "permission"="QUOTE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $quotes = $this->quoteRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            
            $html = $this->renderView('printer/client/quote/index.html.twig', [
                'title' => "LISTE DES DEVIS",
                'entete' => "LISTE DES DEVIS",
                'quotes' => $quotes,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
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
            $response->headers->set('Content-Disposition', 'inline; filename="liste-devis.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;
            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF liste devis: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_quote", methods={"GET"}, 
     * options={"description"="Imprimer le détail du devis", "permission"="QUOTE:PRINTER:SHOW"},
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
            $quote = $this->quoteRepository->findOneByUuid($data->uuid);
            
            if (!$quote) {
                throw new ExceptionApi("Devis non trouvé", 404);
            }
            
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $quote && $quote->getQrCode() ? $quote->getQrCode()->getNom() : null;
            
            $html = $this->renderView('printer/client/quote/new.html.twig', [
                'title' => $quote->getIsBon() ? "BON DE COMMANDE N° " . $quote->getCode() : "DEVIS N° " . $quote->getCode(),
                'entete' => $quote->getIsBon() ? "BON DE COMMANDE N° " . $quote->getCode() : "DEVIS N° " . $quote->getCode(),
                'types' => $quote->getIsBon() ? "Bon de commande" : "Devis",
                'quote' => $quote,
                'qrcode' => $qrcode,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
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
            $response->headers->set('Content-Disposition', 'inline; filename="' . ($quote->getIsBon() ? 'bon-commande-' : 'devis-') . $quote->getCode() . '.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;
            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF devis: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }
}