<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\MandateRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/mandate")
 */
class MandatePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $mandateRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        MandateRepository $mandateRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->mandateRepository = $mandateRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_mandate", methods={"GET"}, 
     * options={"description"="Imprimer la liste des mandats", "permission"="MANDATE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $mandates = $this->mandateRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/mandate/index.html.twig', [
                'title' => "LISTE DES MANDATS",
                'entete' => "LISTE DES MANDATS",
                'mandates' => $mandates,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_mandate", methods={"GET"}, 
     * options={"description"="Imprimer du détail de mandats", "permission"="MANDATE:PRINTER:SHOW"},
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
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $mandate && $mandate->getQrCode() ? $mandate->getQrCode()->getNom() : null;
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $periodiciteR = "mensuellement";
            $limiteR = $mandate->getLimiteR();
            if ($mandate->getPeriodiciteR() === "JOURNALIER") {
                $periodiciteR = "journalier";
            }elseif ($mandate->getPeriodiciteR() === "TRIMESTRIEL") {
                $periodiciteR = "trimestriellement";
            }elseif ($mandate->getPeriodiciteR() === "SEMESTRIEL") {
                $periodiciteR = "semestriellement";
            }elseif ($mandate->getPeriodiciteR() === "ANNUEL") {
                $periodiciteR = "annuellement";
            }else{
                $limiteR = 25;
            }
            $html = $this->renderView('printer/client/mandate/new_mandate.html.twig', [
                'title' => "MANDAT N° " . $mandate->getCode(),
                'entete' => "MANDAT N° " . $mandate->getCode(),
                'mandate' => $mandate,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'qrcode' => $qrcode,
                'user' => $user,
                'periodiciteR' => $periodiciteR,
                'limiteR' => $limiteR,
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
