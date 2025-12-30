<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\HomeRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/task")
 */
class TaskPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $settingRepository;
    private $agencyRepository;
    private $homeRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        HomeRepository $homeRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->agencyRepository = $agencyRepository;        
        $this->userRepository = $userRepository;
        $this->homeRepository = $homeRepository;        
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_tache_home_printer", methods={"GET"}, 
     * options={"description"="Imprimer taches d'une maison", "permission"="TASK:PRINTER:SHOW"},
     * defaults={"uuid"="", "userKey"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            // dd($data);

            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $home = $this->homeRepository->findOneByUuid($data->uuid);            
            $setting = $this->settingRepository->findOneByAgency($agency);

            $html = $this->renderView('printer/client/task/find.html.twig', [
                'title' => "LISTE DES TACHES DE LA MAISON " . strtoupper($home->getSearchableDetail()),               
                'home' => $home,
                'user' => $user,
                // 'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
