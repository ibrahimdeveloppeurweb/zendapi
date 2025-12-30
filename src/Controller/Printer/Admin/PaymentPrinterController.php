<?php

namespace App\Controller\Printer\Admin;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Admin\PaymentBillRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/admin/payment")
 */
class PaymentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $paymentRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        PaymentBillRepository $paymentRepository,
        SettingRepository $settingRepository
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->paymentRepository = $paymentRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="index_printer_payment_admin", methods={"GET"}, 
     * options={"description"="Imprimer la liste des paiements agence", "permission"="PAYMENT:BILL:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepository->findFilter($data, null);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/payment/index.html.twig', [
                'title' => "LISTE DES PAIEMENTS",
                'entete' => "LISTE DES PAIEMENTS",
                'payments' => $payments,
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
     * @Route("/{userKey}/{uuid}", name="show_printer_payment_admin", methods={"GET"}, 
     * options={"description"="Imprimer le détails d'un paiment", "permission"="PAYMENT:BILL:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payment = $this->paymentRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency(null);
            $html = $this->renderView('printer/admin/payment/find.html.twig', [
                'title' => "CLIENT N° ".$payment->getCode(),
                'entete' => "CLIENT N° ".$payment->getCode(),
                'payment' => $payment,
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
