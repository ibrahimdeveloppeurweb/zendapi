<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Extra\SettingTemplateManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Extra\SettingTemplateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/extra/setting/template")
 */
class SettingTemplateController extends AbstractController
{
    private $settingTemplateRepository;
    private $settingTemplateManager;
    public function __construct(
        SettingTemplateRepository $settingTemplateRepository,
        SettingTemplateManager $settingTemplateManager
    )
    {
        $this->settingTemplateRepository = $settingTemplateRepository;
        $this->settingTemplateManager = $settingTemplateManager;
    }

    /**
     * @Route("/", name="index_template", methods={"GET"}, 
     * options={"description"="Liste des template utilisateur", "permission"="SETTING:TEMPLATE:LIST"})
     */
    public function index()
    {
        $templates = $this->settingTemplateRepository->findBy([], ['createdAt' => 'DESC'], 10);
        return $this->json($templates, 200, [], ['groups' => 'default']);
    }

    /**
     * @Route("/agency", name="agency_setting_template", methods={"POST"}, 
     * options={"description"="Paramètre template de l'agence", "permission"="SETTING:TEMPLATE:AGENCY"})
    */
    public function agency(Request $request)
    {          
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $sms = $this->settingTemplateManager->update($data, $agency);               
            $response = (new JsonHelper($sms, 'Paramètre SMS actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sms']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['sms']]);
    }
    
    /**
     * @Route("/admin", name="admin_setting_template", methods={"POST"}, 
     * options={"description"="Paramètre template de l'admin", "permission"="SETTING:TEMPLATE:ADMIN"})
    */
    public function admin(Request $request)
    {          
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $sms = $this->settingTemplateManager->update($data, $agency);               
            $response = (new JsonHelper($sms, 'Paramètre SMS actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sms']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['sms']]);
    }
}