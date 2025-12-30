<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Extra\SettingSmsManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Extra\SettingSmsRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/extra/setting/sms")
 */
class SettingSmsController extends AbstractController
{
    private $settingSmsRepository;
    private $settingSmsManager;
    public function __construct(
        SettingSmsRepository $settingSmsRepository,
        SettingSmsManager $settingSmsManager
    ) {
        $this->settingSmsRepository = $settingSmsRepository;
        $this->settingSmsManager = $settingSmsManager;
    }

    /**
     * @Route("/", name="index_setting_sms", methods={"GET"}, 
     * options={"description"="Liste des parametres SMS", "permission"="SETTING:SMS:LIST"})
     */
    public function index()
    {
        $sms = $this->settingSmsRepository->findBy([], [], 30);
        return $this->json($sms, 200, [],['groups' => ['sms']]);
    }

    /**
     * @Route("/show", name="show_setting_sms", methods={"GET"}, 
     * options={"description"="Détails d'un paramètre SMS", "permission"="SETTING:SMS:SHOW"})
     */
    public function show()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $sms = $this->settingSmsRepository->findBySetting($agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sms']]);
        }
        return $this->json($sms, 200, [],['groups' => ['sms']]);
    }

    /**
     * @Route("/agency", name="agency_setting_sms", methods={"POST"}, 
     * options={"description"="Paramètre SMS de l'agence", "permission"="SETTING:SMS:AGENCY"})
    */
    public function agency(Request $request)
    {          
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $sms = $this->settingSmsManager->update($data, $agency);               
            $response = (new JsonHelper($sms, 'Paramètre SMS actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sms']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['sms']]);
    }
    
    /**
     * @Route("/admin", name="admin_setting_sms", methods={"POST"}, 
     * options={"description"="Paramètre SMS de l'admin", "permission"="SETTING:SMS:ADMIN"})
    */
    public function admin(Request $request)
    {          
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $sms = $this->settingSmsManager->update($data, $agency);               
            $response = (new JsonHelper($sms, 'Paramètre SMS actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sms']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['sms']]);
    }
}
