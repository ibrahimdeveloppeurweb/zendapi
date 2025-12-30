<?php

namespace App\Controller\Report\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\PaymentCustomerRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/report/agency/customer")
 */
class CustomerReportController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $folderCustomerRepository;
    private $paymentCustomerRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        FolderCustomerRepository $folderCustomerRepository,
        PaymentCustomerRepository $paymentCustomerRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
    }

    /**
     * @Route("/compte/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_customer_compte", methods={"GET"}, 
     * options={"description"="Rapport compte client", "permission"="REPORT:CUSTOMER:COMPTE"})
     */
    public function compte(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $counts = $this->folderCustomerRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/customer/compte.html.twig', [
                'title' => "RELEVÉ DE COMPTE ACQUEREUR",
                'entete' => "RELEVÉ DE COMPTE ACQUEREUR",
                'counts' => $counts,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/dossier/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_customer_folder", methods={"GET"}, 
     * options={"description"="Rapport dossier client", "permission"="REPORT:CUSTOMER:FOLDER"})
     */
    public function dossier(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $folders = $this->folderCustomerRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/customer/folder.html.twig', [
                'title' => "RELEVÉ DE DOSSIER CLIENT",
                'entete' => "RELEVÉ DE DOSSIER CLIENT",
                'folders' => $folders,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/paiement/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_customer_paiement", methods={"GET"}, 
     * options={"description"="Rapport paiement client", "permission"="REPORT:CUSTOMER:PAIMENT"})
     */
    public function paiement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $paiements = $this->paymentCustomerRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/customer/payment.html.twig', [
                'title' => "RELEVÉ DE PAIMENT CLIENT",
                'entete' => "RELEVÉ DE PAIMENT CLIENT",
                'paiements' => $paiements,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
