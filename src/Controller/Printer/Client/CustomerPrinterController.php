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
use App\Repository\Client\CustomerRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/customer")
 */
class CustomerPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $customerRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        CustomerRepository $customerRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->customerRepository = $customerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_customer", methods={"GET"}, 
     * options={"description"="Imprimer la liste des clients", "permission"="CUSTOMER:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $customers = $this->customerRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/customer/index.html.twig', [
                'title' => "LISTE DES CLIENTS",
                'entete' => "LISTE DES CLIENTS",
                'customers' => $customers,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_customer", methods={"GET"}, 
     * options={"description"="Imprimer du détail le client", "permission"="CUSTOMER:PRINTER:SHOW"},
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
            $customer = $this->customerRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $customer && $customer->getQrCode() ? $customer->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/client/customer/find.html.twig', [
                'title' => "FICHE DU CLIENT " . $customer->getNom(),
                'customer' => $customer,
                'user' => $user,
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
