<?php

namespace App\Controller\Printer\Budget;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Manager\Budget\TypeLoadManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Extra\SettingRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Budget\TypeLoadRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/budget/type/load")
 */
class TypeLoadPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $trusteeRepository;
    private $typeLoadRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        TypeLoadRepository $typeLoadRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->typeLoadRepository = $typeLoadRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{autre}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_typeload", methods={"GET"}, 
     * options={"description"="Imprimer la liste des type de charge", "permission"="TYPE-LOAD:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $typeload = $this->typeLoadRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/budget/type-load/index.html.twig', [
                'title' => "LISTE DES TYPES DE CHARGES",
                'entete' => "LISTE DES TYPES DE CHARGES",
                'charge' => $typeload,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_typeload", methods={"GET"}, 
     * options={"description"="Imprimer le détail du type de charge", "permission"="TYPE-LOAD:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $typeload = $this->typeLoadRepository->findOneByUuid($data->uuid);
            $qrcode = $typeload && $typeload->getQrCode() ? $typeload->getQrCode()->getNom() : null;
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/budget/type-load/find.html.twig', [
                'title' => "DÉTAILS DU TYPE DE CHARGE ",
                'entete' => "DÉTAILS DU TYPE DE CHARGE ",
                'charge' => $typeload,
                'qrcode' => $qrcode,
                'user' => $user,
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
