<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\PaymentRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\AgentRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route("/printer/agency/payment")
 */
class PaymentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $paymentRepository;
    private $settingRepository;
    private $agentRepository;

    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        PaymentRepository $paymentRepository,
        AgentRepository $agentRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agentRepository = $agentRepository;
        $this->agencyRepository = $agencyRepository;
        $this->paymentRepository = $paymentRepository;
        $this->settingRepository = $settingRepository;
    }


    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_payment", methods={"GET"}, 
     * options={"description"="Imprimer la liste des paiements", "permission"="PAYMENT:PRINTER:LIST"})
     */  
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency
        );
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $html = $this->renderView('printer/client/payment/index.html.twig', [
                'title' => "LISTE DES PAIEMENTS",
                'entete' => "LISTE DES PAIEMENTS",
                'payments' => $payments,
                'user' => $user,
                'agency' => $agency,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_payment", methods={"GET"}, 
     * options={"description"="Imprimer de reçu de paiement", "permission"="PAYMENT:PRINTER:SHOW"},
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
            $payment = $this->paymentRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $payment && $payment->getQrCode() ? $payment->getQrCode()->getNom() : null;
            // $html = $this->renderView('printer/client/payment/find.html.twig', [
            $html = $this->renderView('printer/client/payment/receipt2paiement/find.html.twig', [
                // 'title' => "REÇU DE PAIEMENT N° " . $payment->getCode(),
                'title' => "REÇU DE PAIEMENT",
                'user' => $user,
                'agency' => $agency,
                'qrcode' => $qrcode,
                'payment' => $payment,
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/associe", name="show_printer_payment_associe", methods={"POST"}, 
     * options={"description"="Imprimer en association plusieurs reçu", "permission"="PAYMENT:PRINTER:ASSOCIE:SHOW"})
     */
    public function associe(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $contract = null;
            $payments = new ArrayCollection();
            foreach ($data->lignes as $item) {
                if($item->checked === true && TypeVariable::is_not_null($item->uuid) && $item->uuid){
                    /** @var Payment $payment */
                    $payment = $this->paymentRepository->findOneByUuid($item->uuid);
                    if(!$payment) {
                        throw new ExceptionApi(
                            "Un ou plusieurs des loyers sélectionnés sont introuvable(s).",
                            ['msg' => "Un ou plusieurs des loyers sélectionnés sont introuvable(s)."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                    $contract = $payment->getInvoice()->getContract();
                    if($payment){
                        $payments->add($payment);
                    }
                }
            }
            $setting = $this->settingRepository->findOneByAgency($payments[0]->getAgency());
            $html = $this->renderView('printer/client/payment/associe.html.twig', [
                'title' => "REÇU ASSOCIATIF DE PAIEMENT",
                'setting' => $setting,
                'contract' => $contract,
                'payments' => $payments
            ]);
            return $this->printer->pageA4($html, false, null, 'portrait', 'blob');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/recouvrement/{agent}/{dateD}/{dateF}", 
     * name="index_printers_recouvrement", methods={"GET"}, 
     * options={"description"="Imprimer la liste des recouvrements", "permission"="RECOUVREMENT:PRINTER:LIST"})
     */  
    public function recouvrement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $agent = $this->userRepository->findOneByUuid($data->agent);
            $this->checkManager->checkRequirements($agent->getAgency()->getUuid(), $agent->getUuid());
            $agency = $this->agencyRepository->findOneByUuid($agent->getAgency()->getUuid());
            $data->agent = $agent->getId();
            $payments = $this->paymentRepository->findAgent($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $dateD = new \DateTime($data->dateD); 
            $dateF = new \DateTime($data->dateF); 
            $html = $this->renderView('printer/client/payment/recouvrement.html.twig', [
                'title' => "LISTE DES RECOUVREMENTS DE ". strtoupper($agent->getNom()). " DE ".  $dateD->format('d/m/Y').  " AU  " .$dateF->format('d/m/Y'),
                'entete' => "LISTE DES RECOUVREMENTS DE ". strtoupper($agent->getNom()). " DE ".  $dateD->format('d/m/Y').  " AU  " .$dateF->format('d/m/Y'),
                'payments' => $payments,
                'user' => $agent,
                'agency' => $agency,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
