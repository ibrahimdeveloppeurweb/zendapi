<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Trustee\InfrastructureRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/infrastructure")
 */
class InfrastructurePrinterController extends AbstractController
{
    /** @var TypeVariable $type */
    private $type;
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $trusteeRepository;
    private $agencyRepository;
    private $settingRepository;
    private $infrastructureRepository;
    public function __construct(
        Printer $printer,
        TypeVariable $type,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        InfrastructureRepository $infrastructureRepository
    ) {
        $this->type = $type;
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->settingRepository = $settingRepository;
        $this->infrastructureRepository = $infrastructureRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{trustee}/{type}/{name}/{etat}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_infrastructure", methods={"GET"}, 
     * options={"description"="Imprimer la liste des infrastructures", "permission"="INFRASTRUCTURE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $infrastructures = $this->infrastructureRepository->findFilter($data, $agency, $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/infrastructure/index.html.twig', [
                'title' => "LISTE DES INFRASTRUCTURES",
                'entete' => "LISTE DES INFRASTRUCTURES",
                'infrastructures' => $infrastructures,
                'user' => $user,
                'agency' => $agency,
                'trustee' => $trustee,
                'setting' => $setting,
                'trustee' => $trustee
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_infrastructure", methods={"GET"}, 
     * options={"description"="Imprimer le détail de l'infrastructure", "permission"="INFRASTRUCTURE:PRINTER:SHOW"},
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
            $infrastructure = $this->infrastructureRepository->findOneByUuid($data->uuid);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrcode = $infrastructure && $infrastructure->getQrCode() ? $infrastructure->getQrCode()->getNom() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/infrastructure/find.html.twig', [
                'title' => "FICHE DE L'INFRASTRUCTURE " . $infrastructure->getNom(),
                'entete' => "FICHE DE L'INFRASTRUCTURE " . $infrastructure->getNom(),
                'infrastructure' => $infrastructure,
                'qrcode' => $qrcode,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'trustee' => $trustee
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
