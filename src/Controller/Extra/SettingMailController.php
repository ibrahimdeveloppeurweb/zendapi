<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Extra\SettingMailManager;
use App\Repository\Extra\SettingMailRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/extra/setting/mail")
 */
class SettingMailController extends AbstractController
{
    private $settingMailRepository;
    private $settingMailManager;
    public function __construct(
        SettingMailRepository $settingMailRepository,
        SettingMailManager $settingMailManager
    )
    {
        $this->settingMailRepository = $settingMailRepository;
        $this->settingMailManager = $settingMailManager;
    }

    /**
     * @Route("/", name="index_setting_mail", methods={"GET"}, 
     * options={"description"="Liste des parametres MAILS", "permission"="SETTING:MAIL:LIST"})
     */
    public function index()
    {
        $mail = $this->settingMailRepository->findBy([], [], 30);
        return $this->json($mail, 200, [],['groups' => ['mail']]);
    }

    
     /**
     * @Route("/show", name="show_setting_mail", methods={"GET"}, 
     * options={"description"="Détails d'un paramètre MAIL", "permission"="SETTING:MAIL:SHOW"})
     */
    public function show()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $mail = $this->settingMailRepository->findBySetting($agency);                     
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mail']]);
        }
        return $this->json($mail, 200, [],['groups' => ['mail']]);
    }

    /**
     * @Route("/agency", name="agency_setting_mail", methods={"POST"}, 
     * options={"description"="Paramètre MAILS de l'agence", "permission"="SETTING:MAIL:AGENCY"})
    */
    public function agency(Request $request)
    {          
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $mail = $this->settingMailManager->update($data, $agency);               
            $response = (new JsonHelper($mail, 'Paramètre MAILS actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mail']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['mail']]);
    }

    /**
     * @Route("/admin", name="admin_setting_mail", methods={"POST"}, 
     * options={"description"="Paramètre MAILS de l'admin", "permission"="SETTING:MAIL:ADMIN"})
    */
    public function admin(Request $request)
    {          
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $mail = $this->settingMailManager->update($data, $agency);               
            $response = (new JsonHelper($mail, 'Paramètre MAILS actualisé avec succès','success', 201, []))->serialize();          
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mail']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['mail']]);
    }
}