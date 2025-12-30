<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Utils\Convertir;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\PaymentCustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/payment/customer")
 */
class PaymentCustomerPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $paymentCustomerRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        PaymentCustomerRepository $paymentCustomerRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_payment_customer", methods={"GET"}, 
     * options={"description"="Imprimer la liste des paiements client", "permission"="PAYMENTCUSTOMER:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentCustomerRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/payment-customer/index.html.twig', [
                'title' => "LISTE DES PAIEMENTS CLIENTS",
                'entete' => "LISTE DES PAIEMENTS CLIENTS",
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_payment_customer", methods={"GET"}, 
     * options={"description"="Imprimer de reçu de paiement client", "permission"="PAYMENTCUSTOMER:PRINTER:SHOW"},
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
            $payment = $this->paymentCustomerRepository->findOneByUuid($data->uuid);
            $folder = $payment && $payment->getInvoice() && $payment->getInvoice()->getFolder() ?  $payment->getInvoice()->getFolder() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $payment && $payment->getQrCode() ? $payment->getQrCode()->getNom() : null;
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $lettre = new Convertir();
            $paye = $lettre->ConvNumberLetter($payment->getMontant(), 1, 0) . " FCFA ";
                $html = $this->renderView('printer/client/payment-customer/printer/receipt2paiement/find.html.twig', [
                'title' => "REÇU DE PAIEMENT ",
                // 'title' => "REÇU DE PAIEMENT N° " . $payment->getCode(),
                // 'entete' => "REÇU DE PAIEMENT N° " . $payment->getCode(),
                'payment' => $payment,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'libelle' => "Paiement du ",
                'user' => $user,
                'paye' => $paye,
                'folder' => $folder,
                'qrcode' => $qrcode,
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
