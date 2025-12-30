<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\NoticeRepository;
use App\Manager\Client\NoticeManager;
use App\Entity\Client\Notice;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/notice")
 */
class NoticePrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $noticeManager;
    private $userRepository;
    private $agencyRepository;
    private $noticeRepository;
    private $penalityRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        NoticeRepository $noticeRepository,
        PenalityRepository $penalityRepository,
        NoticeManager $noticeManager
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->noticeRepository = $noticeRepository;
        $this->penalityRepository = $penalityRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->noticeManager = $noticeManager;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_notice", methods={"GET"}, 
     * options={"description"="Imprimer la liste des avis echéances", "permission"="NOTICE:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $notices = $this->noticeRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/notice/index.html.twig', [
                'title' => "LISTE DES AVIS ECHEANCES",
                'entete' => "LISTE DES AVIS ECHEANCES",
                'notices' => $notices,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_notice", methods={"GET"}, 
     * options={"description"="Imprimer du détail d'un avis echeances", "permission"="NOTICE:PRINTER:SHOW"},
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

            $notice = $this->noticeRepository->findOneByUuid($data->uuid);
            
            $invoiceNotices = $this->noticeManager->noticeData($notice);
            
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $notice && $notice->getQrCode() ? $notice->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/client/notice/find.html.twig', [
                'title' => "AVIS ECHEANCE N° " . $notice->getCode(),
                'entete' => "AVIS ECHEANCE N° " . $notice->getCode(),
                'invoiceNotices' => $invoiceNotices,
                'notice' => $notice,
                //'rent' => $rent,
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
