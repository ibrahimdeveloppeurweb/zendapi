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
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\PaymentRepaymentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/repayment/payment")
 */
class PaymentRepaymentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $paymentRepaymentRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_payment_repayment", methods={"GET"}, 
     * options={"description"="Imprimer la liste des paiements reverssement", "permission"="PAYMENT:REPAYMENT:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepaymentRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/payment-repayment/index.html.twig', [
                'title' => "LISTE DES PAIEMENTS REVERSEMENT",
                'entete' => "LISTE DES PAIEMENTS REVERSEMENT",
                'payments' => $payments,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printers_payment_repayment", methods={"GET"}, 
     * options={"description"="Imprimer du détail de paiement reverssement", "permission"="PAYMENT:REPAYMENT:PRINTER:SHOW"},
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
            $payment = $this->paymentRepaymentRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $payment && $payment->getQrCode() ? $payment->getQrCode()->getNom() : null;
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $invoice = $payment->getInvoice();
            $html = $this->renderView('printer/client/payment-repayment/receipt2paiement/find.html.twig', [
                'libellé' => "Paiement reversement du ",
                'title' => "REÇU DE PAIEMENT N° " . $payment->getCode(),
                'titre' => "REÇU DE PAIEMENT",
                'payment' => $payment,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
                'invoice' => $invoice
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
