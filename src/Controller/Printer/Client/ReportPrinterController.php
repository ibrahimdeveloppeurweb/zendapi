<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\ReportRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/report")
 */
class ReportPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $settingRepository;
    private $agencyRepository;
    private $reportRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        ReportRepository $reportRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->agencyRepository = $agencyRepository;        
        $this->userRepository = $userRepository;
        $this->reportRepository = $reportRepository;        
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_rapport_printer", methods={"GET"}, 
     * options={"description"="Imprimer un rapport journalier", "permission"="REPORT:PRINTER:SHOW"},
     * defaults={"uuid"="", "userKey"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $report = $this->reportRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            // $qrcode = $report && $report->getQrCode() ? $report->getQrCode()->getNom() : null;

            // dd($report);
            $html = $this->renderView('printer/client/report/find.html.twig', [
                'title' => "RAPPORT JOURNALIER " . strtoupper($report->getLibelle()) .' DU '.$report->getDateD()->format('d-m-Y'),               
                'report' => $report,
                'user' => $user,
                // 'qrcode' => $qrcode,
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
