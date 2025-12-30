<?php

namespace App\Controller\Extra;

use App\Entity\Client\Promotion;
use App\Entity\Client\Subdivision;
use App\Helpers\JsonHelper;
use App\Repository\Admin\AgencyRepository;
use App\Exception\ExceptionApi;
use App\Manager\Extra\SettingManager;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * 
 * @Route(path="/footer/setting")
 */
class FooterSettingController extends AbstractController
{
    private $agencyRepository;
    private $settingRepository;
    private $settingManager;

    public function __construct(
        AgencyRepository $agencyRepository,
        SettingManager $settingManager,
        SettingRepository $settingRepository
    ) {
        $this->agencyRepository = $agencyRepository;
        $this->settingManager = $settingManager;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/", name="list_footer", methods={"GET"},
     * options={"description"="Liste des informations du pieds de page"})
     */
    public function getFooter(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        $agency = null;
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid($requestData->agency);         
        }        
        if($agency) {      
            $setting = $this->settingRepository->findOneByAgency($agency);         
            return $this->json($setting, 200, [], ['groups' => ['default','setting']]);
        }
        $setting = $this->settingRepository->findBy([], ['id' => 'DESC'], 10);                   
        return $this->json($setting, 200, [], ['groups' => ['setting','default']]);
    }

     /**
     * @Route("/udpate", name="update_footer", methods={"POST"},
     * options={"description"="Mettre à jour les informations du pieds de page"})
     */
    public function updateFooter(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $data->interface = "web";
            $setting = $this->settingManager->update($data, $agency);               
            $response = (new JsonHelper($setting, 'Pieds de page modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['city']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['city']]);
        }
    }
}
