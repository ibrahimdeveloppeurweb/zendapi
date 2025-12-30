<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Utils\TypeVariable;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/tantieme")
 */
class TantiemePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $tantiemeRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        TantiemeRepository $tantiemeRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->settingRepository = $settingRepository;
        $this->tantiemeRepository = $tantiemeRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{trustee}/{owner}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_tantieme", methods={"GET"}, 
     * options={"description"="Imprimer la liste des millièmes", "permission"="TANTIEME:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $tantiemes = $this->tantiemeRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/tantieme/index.html.twig', [
                'title' => "LISTE DES MILLIÈMES",
                'entete' => "LISTE DES MILLIÈMES",
                'tantiemes' => $tantiemes,
                'user' => $user,
                'agency' => $agency,
                'trustee' => $data->trustee,
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_tantieme", methods={"GET"}, 
     * options={"description"="Imprimer le détail du millième", "permission"="TANTIEME:PRINTER:SHOW"},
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
            $tantieme = $this->tantiemeRepository->findOneByUuid($data->uuid);
            $qrcode = $tantieme && $tantieme->getQrCode() ? $tantieme->getQrCode()->getNom() : null;
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/tantieme/find.html.twig', [
                'title' => "FICHE DU MILLIÈME DE " . $tantieme->getOwner()->getNom(),
                'entete' => "FICHE DU MILLIÈME DE " . $tantieme->getOwner()->getNom(),
                'tantieme' => $tantieme,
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
