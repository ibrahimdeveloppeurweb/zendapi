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
use App\Repository\Client\ProspectRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/prospect")
 */
class ProspectionPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $prospectRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        ProspectRepository $prospectRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->prospectRepository = $prospectRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_promotion", methods={"GET"}, 
     * options={"description"="Imprimer la liste des promotions", "permission"="PROMOTION:PRINTER:LIST"})
     */
    // public function index(Request $request)
    // {
    //     try {
    //         $params = $request->attributes->get('_route_params');
    //         $data = \json_decode(json_encode($params));
    //         $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
    //         $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
    //         $user = $this->userRepository->findOneByUuid($data->userKey);
    //         $promotions = $this->promotionRepository->findFilter($data, $agency);
    //         $setting = $this->settingRepository->findOneByAgency($agency);
    //         $html = $this->renderView('printer/client/promotion/index.html.twig', [
    //             'title' => "LISTE DES PROMOTIONS",
    //             'entete' => "LISTE DES PROMOTIONS",
    //             'promotions' => $promotions,
    //             'user' => $user,
    //             'agency' => $agency,
    //             'setting' => $setting,
    //         ]);
    //         $this->printer->pageA4($html, false, null, 'portrait');
    //     } catch (ExceptionApi $e) {
    //         $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
    //         return $this->json($response, $e->getCode());
    //     }
    // }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_prospection", methods={"GET"}, 
     * options={"description"="Imprimer du détail du prospect", "permission"="PROSPECTION:PRINTER:SHOW"},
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
            $prospect = $this->prospectRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $prospect && $prospect->getQrCode() ? $prospect->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/client/prospect/find.html.twig', [
                'title' => "PROSPECT N° " . $prospect->getCode(),
                'entete' => "PROSPECT N° " . $prospect->getCode(),
                'prospect' => $prospect,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            return $this->printer->pageA4($html, false, null, 'portrait');
            // $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
