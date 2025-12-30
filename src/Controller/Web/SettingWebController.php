<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Web\SettingWebManager;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="/prospect/parametre")
 */
class SettingWebController extends AbstractController
{
    private $agencyRepository;
    private $parametreManager;
    public function __construct(
        AgencyRepository $agencyRepository,
        SettingWebManager $parametreManager
    ){
        $this->parametreManager = $parametreManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/logo", name="logo_parametre_web_prospect", methods={"POST"}, 
     * options={"description"="Ajouter un logo au site web de reservation"})
     */
    public function logo(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->parametreManager->logo($data);
            $response = (new JsonHelper($agency, "Le logo de votre site a bien été enregistré avec succès",'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency',"default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency',"default"]]);
    }

    /**
     * @Route("/background", name="background_parametre_web_prospect", methods={"POST"}, 
     * options={"description"="Ajouter une image background au site web de reservation"})
     */
    public function background(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->parametreManager->background($data);
            $response = (new JsonHelper($agency, "Le image background de votre site a bien été enregistré avec succès",'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency',"default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency',"default"]]);
    }

    /**
     * @Route("/color", name="color_parametre_web_prospect", methods={"POST"}, 
     * options={"description"="Ajouter une charte graphique de couleur au site web de reservation"})
     */
    public function color(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->parametreManager->color($data);
            $response = (new JsonHelper($agency, "Les couleurs du  site a bien été enregistré avec succès",'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency',"default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency',"default"]]);
    }

    /**
     * @Route("/partenaire", name="partenaires_parametre_web_prospect", methods={"POST"}, 
     * options={"description"="Ajouter une les partenaires de votre agence au site web de reservation"})
     */
    public function partenaires(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->parametreManager->partenaires($data);
            $response = (new JsonHelper($agency, "Les partenaires de votre agence ont bien été enregistré avec succès",'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency',"default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency',"default"]]);
    }

    /**
     * @Route("/mission", name="mission_parametre_web_prospect", methods={"POST"}, 
     * options={"description"="Ajouter les objectifs de votre agence au site web de reservation"})
     */
    public function mission(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->parametreManager->mission($data);
            $response = (new JsonHelper($agency, "Les objectifs de votre ont bien été enregistré avec succès",'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency',"default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency',"default"]]);
    }
}