<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TreasuryManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\TreasuryRepository;
use DateTime;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/treasury")
 */
class TreasuryPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $treasuryRepository;
    private $settingRepository;
    private $treasuryManager;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TreasuryRepository $treasuryRepository,
        TreasuryManager $treasuryManager
    )
    {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->treasuryManager = $treasuryManager;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_treasury", methods={"GET"}, 
     * options={"description"="Imprimer la liste des tresoreries", "permission"="TREASURY:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $treasuries = $this->treasuryRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/treasury/index.html.twig', [
                'title' => "LISTE DES TRESORERIES",
                'entete' => "LISTE DES TRESORERIES",
                'treasuries' => $treasuries,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/statements/{agencyKey}/{userKey}/{uuid}/{dateD}/{dateF}", name="statements_printer_treasury", methods={"GET"}, 
     * options={"description"="Imprimer du relevé de compte d'une trésorerie", "permission"="TREASURY:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"="", "dateD"="", "dateF"=""})
     */
    public function statements(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $treasury = $this->treasuryRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $filter = [
                'treasuryUuid' => $treasury->getUuid(),
                'dateD' => $data->dateD,
                'dateF' => $data->dateF,
            ];
            $statements = $this->treasuryManager->getAccountStatements(json_decode(json_encode($filter)));
            $totalC = 0;
            $totalD = 0;
            foreach ($statements as $statement) {
                if ($statement['type'] === "CREDIT") {
                    $totalC += $statement['montant'];
                }
                if ($statement['type'] === "DEBIT") {
                    $totalD += $statement['montant'];
                }
            }
            $html = $this->renderView('printer/client/treasury/statements.html.twig', [
                // 'title' => "RELEVÉ DE COMPTE DE LA TRÉSORERIE " . $treasury->getNom() .' DU ' . (new DateTime($data->dateD))->format('d-m-Y') . ' AU ' . (new DateTime($data->dateF))->format('d-m-Y'),
                'title' => "RELEVÉ DE COMPTE",
                'owntreasuryer' => $treasury,
                'user' => $user,
                // 'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
                'statements' => $statements,
                'nom'=> $treasury->getNom(),
                'totalC' => $totalC,
                'totalD' => $totalD,
                'dateD' => $data->dateD,
                'dateF' => $data->dateF
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
