<?php

namespace App\Controller\Report\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RentRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/report/agency/tenant")
 */
class TenantReportController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $rentRepository;
    private $agencyRepository;
    private $tenantRepository;
    private $paymentRepository;
    private $contractRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        RentRepository $rentRepository,
        AgencyRepository $agencyRepository,
        TenantRepository $tenantRepository,
        PaymentRepository $paymentRepository,
        ContractRepository $contractRepository,
        SettingRepository $settingRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->rentRepository = $rentRepository;
        $this->agencyRepository = $agencyRepository;
        $this->tenantRepository = $tenantRepository;
        $this->paymentRepository = $paymentRepository;
        $this->contractRepository = $contractRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/compte/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_tenant_compte", methods={"GET"}, 
     * options={"description"="Rapport compte locataire", "permission"="REPORT:TENANT:COMPTE"})
     */
    public function compte(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $counts = $this->tenantRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/tenant/compte.html.twig', [
                'title' => "RELEVÉ DE COMPTE LOCATAIRE",
                'entete' => "RELEVÉ DE COMPTE LOCATAIRE",
                'counts' => $counts,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'setting' => $setting,
                'categorie' => $data->categorie,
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
     * @Route("/loyer/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_tenant_rent", methods={"GET"}, 
     * options={"description"="Rapport loyers locataire", "permission"="REPORT:TENANT:RENT"})
     */
    public function loyer(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $rents = $this->rentRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/tenant/rent.html.twig', [
                'title' => "RELEVÉ DE LOYER LOCATAIRE",
                'rents' => $rents,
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
     * @Route("/contrat/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_tenant_contract", methods={"GET"}, 
     * options={"description"="Rapport contrat locataire", "permission"="REPORT:TENANT:CONTRACT"})
     */
    public function contrat(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $contracts = $this->contractRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/tenant/contract.html.twig', [
                'title' => "RELEVÉ DE CONTRAT LOCATAIRE",
                'contracts' => $contracts,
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
     * @Route("/contract-terme/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}", 
     * name="report_tenant_terme_contract", methods={"GET"}, 
     * options={"description"="Rapport contrat locataire", "permission"="REPORT:TENANT:CONTRACT:TERME"})
     */
    public function contraTerme(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $contracts = $this->contractRepository->findReportTerme($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/tenant/contract.html.twig', [
                'title' => "LISTE DES CONTRATS À TERME",
                'contracts' => $contracts,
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
     * name="report_tenant_payment", methods={"GET"}, 
     * options={"description"="Rapport paiements locataire", "permission"="REPORT:TENANT:PAIEMENT"})
     */
    public function paiement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('report/client/tenant/payment.html.twig', [
                'title' => "RELEVÉ DE PAIMENT LOCATAIRE",
                'payments' => $payments,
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
