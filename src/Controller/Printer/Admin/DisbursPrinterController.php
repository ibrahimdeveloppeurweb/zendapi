<?php

namespace App\Controller\Printer\Admin;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Admin\DisbursRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/admin/disburs")
 */
class DisbursPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $disbursRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        DisbursRepository $disbursRepository,
        SettingRepository $settingRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->disbursRepository = $disbursRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="index_printers_disburs", methods={"GET"}, 
     * options={"description"="Imprimer la liste des décaissement", "permission"="DISBURS:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $disbursies = $this->disbursRepository->findFilter($data);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/disburs/index.html.twig', [
                'title' => "LISTE DES DÉCAISSEMENTS",
                'entete' => "LISTE DES DÉCAISSEMENTS",
                'disbursies' => $disbursies,
                'user' => $user,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{userKey}/{uuid}", name="show_printer_disbursies", methods={"GET"}, 
     * options={"description"="Imprimer du détails d'un décaissement", "permission"="DISBURS:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $disburs = $this->disbursRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/disburs/find.html.twig', [
                'title' => "DÉCAISSEMENT N° ".$disburs->getCode(),
                'entete' => "DÉCAISSEMENT N° ".$disburs->getCode(),
                'user' => $user,
                'disburs' => $disburs,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
