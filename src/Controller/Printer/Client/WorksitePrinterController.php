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
use App\Repository\Client\WorksiteRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/worksite")
 */
class WorksitePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $settingRepository;
    private $worksiteRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        WorksiteRepository $worksiteRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->worksiteRepository = $worksiteRepository;        
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{uuid}", name="show_printer_dqe", methods={"GET"}, 
     * options={"description"="Imprimer un dévis quantitatif estimatif", "permission"="WORKSITE:PRINTER:SHOW"},
     * defaults={"uuid"="", "userKey"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $dqe = $this->worksiteRepository->findOneByUuid($data->uuid);
            dd($dqe);
            $html = $this->renderView('printer/dmc/dqe/find.html.twig', [
                'title' => "DEVIS QUANTITATIF ET ESTIMATIF",
                'dqe' => $dqe,
                'user' => $user,
                // 'qrcode' => $qrcode
            ]);
            $this->printer->pageA4($html, false, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
