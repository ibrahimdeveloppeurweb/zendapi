<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Trustee\MandateSyndicRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/mandate")
 */
class MandateSyndicPrinterController extends AbstractController
{
    /** @var TypeVariable $type */
    private $type;
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $mandateRepository;
    private $trusteeRepository;
    private $agencyRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        TypeVariable $type,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        MandateSyndicRepository $mandateRepository
    ) {
        $this->type = $type;
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->mandateRepository = $mandateRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{trustee}/{type}/{anneeEx}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_mandate_trustee", methods={"GET"}, 
     * options={"description"="Imprimer la liste des mandats syndics", "permission"="TRUSTEE:MANDATE:PRINTER:LIST"})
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
            $mandates = $this->mandateRepository->findFilter($data, $agency, $trustee);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/mandate/index.html.twig', [
                'title' => "LISTE DES MANDATS DES SYNDICS",
                'entete' => "LISTE DES MANDATS DES SYNDICS",
                'mandates' => $mandates,
                'user' => $user,
                'agency' => $agency,
                'trustee' => $trustee,
                'setting' => $setting
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_mandate_trustee", methods={"GET"}, 
     * options={"description"="Imprimer le détail du mandat syndic", "permission"="TRUSTEE:MANDATE:PRINTER:SHOW"},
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
            $mandate = $this->mandateRepository->findOneByUuid($data->uuid);
            $qrcode = $mandate && $mandate->getQrCode() ? $mandate->getQrCode()->getNom() : null;
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/mandate/find.html.twig', [
                'title' => "FICHE DU MANDAT DU SYNDIC " . $mandate->getTrustee()->getNom(),
                'entete' => "FICHE DU MANDAT DU SYNDIC " . $mandate->getTrustee()->getNom(),
                'mandate' => $mandate,
                'user' => $user,
                'qrcode' => $qrcode,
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
