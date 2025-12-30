<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\RenewMandateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/renew/mandate")
 */
class RenewMandatePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $renewMandateRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        RenewMandateRepository $renewMandateRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->renewMandateRepository = $renewMandateRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_renew_mandate", methods={"GET"}, 
     * options={"description"="Imprimer la liste des renouvellement de mandat", "permission"="RENEW:MANDATE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $renews = $this->renewMandateRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/renew-mandate/index.html.twig', [
                'title' => "LISTE DES RENOUVELLEMENTS MANDATS",
                'entete' => "LISTE DES RENOUVELLEMENTS MANDATS",
                'renews' => $renews,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_renew_mandate", methods={"GET"}, 
     * options={"description"="Imprimer du détail de renouvellement de mandat", "permission"="RENEW:MANDATE:PRINTER:SHOW"},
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
            $renew = $this->renewMandateRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $renew && $renew->getQrCode() ? $renew->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/client/renew-mandate/find.html.twig', [
                'title' => "RENOUVELLEMENT MANDAT N° " . $renew->getCode(),
                'entete' => "RENOUVELLEMENT MANDAT N° " . $renew->getCode(),
                'renew' => $renew,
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
