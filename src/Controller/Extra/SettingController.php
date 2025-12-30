<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Extra\SettingManager;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/extra/setting")
 */
class SettingController extends AbstractController
{
    private $settingRepository;
    private $settingManager;
    public function __construct(
        SettingRepository $settingRepository,
        SettingManager $settingManager
    )
    {
        $this->settingRepository = $settingRepository;
        $this->settingManager = $settingManager;
    }

    /**
     * @Route("/", name="index_setting", methods={"GET"}, 
     * options={"description"="Liste des parametres", "permission"="SETTING:LIST"})
     */
    public function index()
    {
        $settings = $this->settingRepository->findBy([], [], 30);
        return $this->json($settings, 200, [],['groups' => ['setting']]);
    }

    /**
     * @Route("/chef", name="index_chef", methods={"GET"}, 
     * options={"description"="Liste des parametres", "permission"="SETTING:LIST:CHEF"})
     */
    public function getChef()
    {
        $agency = AgencyHelper::agency($this->getUser()); 
        $user = $agency->getSite() ? $agency->getSite()->getChef() : null;
        return $this->json($user, 200, [],['groups' => ['user']]);
    }

    /**
     * @Route("/show", name="show_setting", methods={"GET"}, 
     * options={"description"="Détails d'un paramètre", "permission"="SETTING:SHOW"})
     */
    public function show()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());            
            $setting = $this->settingRepository->findOneByAgency($agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['setting', 'default']]);
        }
        return $this->json($setting, 200, [],['groups' => ['setting', 'default']]);
    }

    /**
     * @Route("/commercial", name="agency_chef_commercial", methods={"POST"}, 
     * options={"description"="Les chef commercial de l'agence", "permission"="SETTING:CHEF:COMMERCIAL"})
    */
    public function commercial(Request $request)
    {  
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $frais = $this->settingManager->commercial($data, $agency);               
            $response = (new JsonHelper($frais, 'Le chef commercial a été ajouté avec succès ','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'default']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['agency', 'default']]);
    }

    /**
     * @Route("/agency", name="agency_setting", methods={"POST"}, 
     * options={"description"="Paramètre général de l'agence", "permission"="SETTING:AGENCY"})
    */
    public function agency(Request $request)
    {  
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $data->interface = "ADMIN";
            $setting = $this->settingManager->update($data, $agency);               
            $response = (new JsonHelper($setting, 'Paramètre actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['setting', 'default']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['setting', 'default']]);
    }
    
    /**
     * @Route("/admin", name="admin_setting", methods={"POST"}, 
     * options={"description"="Paramètre général de l'admin", "permission"="SETTING:ADMIN"})
    */
    public function admin(Request $request)
    {
        try {
            $agency = null;
            $data = \json_decode($request->getContent());
            $setting = $this->settingManager->update($data, $agency);               
            $response = (new JsonHelper($setting, 'Paramètre actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['setting', 'default']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['setting', 'default']]);
    }        
}