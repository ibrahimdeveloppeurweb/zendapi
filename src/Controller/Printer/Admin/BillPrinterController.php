<?php

namespace App\Controller\Printer\Admin;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\BillRepository;
use App\Manager\Printer\Admin\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Extra\SettingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/admin/bill")
 */
class BillPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $billRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        BillRepository $billRepository,
        SettingRepository $settingRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->billRepository = $billRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="index_printers_bill", methods={"GET"}, 
     * options={"description"="Imprimer la liste des factures", "permission"="BILL:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $bills = $this->billRepository->findFilter($data, null);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/bill/index.html.twig', [
                'title' => "LISTE DES FACTURES",
                'entete' => "LISTE DES FACTURES",
                'bills' => $bills,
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
     * @Route("/{userKey}/{uuid}", name="show_printer_bill", methods={"GET"}, 
     * options={"description"="Imprimer du détails d'une facture", "permission"="BILL:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $bill = $this->billRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/bill/find.html.twig', [
                'title' => "FACTURE N° ".$bill->getCode(),
                'entete' => "FACTURE N° ".$bill->getCode(),
                'bill' => $bill,
                'user' => $user,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
