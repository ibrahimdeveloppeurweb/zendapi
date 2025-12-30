<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/terminate")
 */
class TerminatePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $terminateRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TerminateRepository $terminateRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->terminateRepository = $terminateRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_terminate", methods={"GET"}, 
     * options={"description"="Imprimer la liste des resiliations", "permission"="TERMINATE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $terminates = $this->terminateRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/terminate/index.html.twig', [
                'title' => "LISTE DES RÉSILIATIONS",
                'entete' => "LISTE DES RÉSILIATIONS",
                'terminates' => $terminates,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_termante", methods={"GET"}, 
     * options={"description"="Imprimer du détail de résiliation", "permission"="TERMINATE:PRINTER:SHOW"},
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
            $terminate = $this->terminateRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $terminate && $terminate->getQrCode() ? $terminate->getQrCode()->getNom() : null;
            // $html = $this->renderView('printer/client/terminate/find.html.twig', [
                $html = $this->renderView('printer/client/terminate/terminate.html.twig', [
                'title' => "RESILIATION N° " . $terminate->getCode(),
                'entete' => "RESILIATION N° " . $terminate->getCode(),
                'terminate' => $terminate,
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
