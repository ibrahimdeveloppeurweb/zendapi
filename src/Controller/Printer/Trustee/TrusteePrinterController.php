<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/trustee")
 */
class TrusteePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $ownerRepository;
    private $trusteeRepository;
    private $agencyRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        OwnerRepository $ownerRepository,
        TrusteeRepository $trusteeRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{name}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_trustee", methods={"GET"}, 
     * options={"description"="Imprimer la liste des syndics", "permission"="TRUSTEE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $trustees = $this->trusteeRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/trustee/index.html.twig', [
                'title' => "LISTE DES SYNDICS",
                'entete' => "LISTE DES SYNDICS",
                'trustees' => $trustees,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_trustee", methods={"GET"}, 
     * options={"description"="Imprimer le détail du syndic", "permission"="TRUSTEE:PRINTER:SHOW"},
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
            $trustee = $this->trusteeRepository->findOneByUuid($data->uuid);
            // dd($trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $trustee && $trustee->getQrCode() ? $trustee->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/trustee/trustee/find.html.twig', [
                'title' => "FICHE DE DETAIL " . $trustee->getNom(),
                'entete' => "FICHE DE DETAIL " . $trustee->getNom(),
                'trustee' => $trustee,
                'qrcode' => $qrcode,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
