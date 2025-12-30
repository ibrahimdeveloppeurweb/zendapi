<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * @Route("/printer/agency/construction")
 */
class ConstructionPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $constructionRepository;
    
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        ConstructionRepository $constructionRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->constructionRepository = $constructionRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_construction", methods={"GET"}, 
     * options={"description"="Imprimer la liste des interventions", "permission"="CONSTRUCTION:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
           
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $constructions = $this->constructionRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            
            $html = $this->renderView('printer/client/construction/index.html.twig', [
                'title' => "LISTE DES INTERVENTIONS",
                'entete' => "LISTE DES INTERVENTIONS",
                'constructions' => $constructions,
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
            $response->headers->set('Content-Disposition', 'inline; filename="liste-interventions.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF liste interventions: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_construction", methods={"GET"}, 
     * options={"description"="Imprimer du détail d'une intervention", "permission"="CONSTRUCTION:PRINTER:SHOW"},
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
            $construction = $this->constructionRepository->findOneByUuid($data->uuid);
            
            if (!$construction) {
                throw new ExceptionApi("Intervention non trouvée", 404);
            }
            
            $setting = $this->settingRepository->findOneByAgency($agency);

            $html = $this->renderView('printer/client/construction/find.html.twig', [
                'title' => "INTERVENTION N° " . $construction->getCode(),
                'entete' => "INTERVENTION N° " . $construction->getCode(),
                'construction' => $construction,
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
            $response->headers->set('Content-Disposition', 'inline; filename="intervention-' . $construction->getCode() . '.pdf"');
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'public');
            
            return $response;

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        } catch (\Exception $e) {
            // Log de l'erreur pour debug
            error_log("Erreur génération PDF intervention: " . $e->getMessage());
            
            $response = (new JsonHelper(null, 'Erreur lors de la génération du PDF: ' . $e->getMessage(), 'internal_error', 500))->serialize();
            return $this->json($response, 500);
        }
    }
}