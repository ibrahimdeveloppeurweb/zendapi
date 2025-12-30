<?php

namespace App\Controller\Download\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\PaymentRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/download/agency/payment")
 */
class PaymentDownloadController extends AbstractController
{
    private $printer;
    private $userRepository;
    private $paymentRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        PaymentRepository $paymentRepository
    ) {
        $this->printer = $printer;
        $this->userRepository = $userRepository;
        $this->paymentRepository = $paymentRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{userKey}/{uuid}", name="download_printer_payment", methods={"GET"}, 
     * options={"description"="Télécharger le reçu de paiement"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payment = $this->paymentRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($payment->getAgency());
            $title = "REÇU DE PAIEMENT N° " . $payment->getCode();
            $html = $this->renderView('printer/client/payment/receipt2paiement/find.html.twig', [
                'title' => $title,
                'payment' => $payment,
                'user' => $user,
                'agency' => $payment->getAgency(),
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, true, $title);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
