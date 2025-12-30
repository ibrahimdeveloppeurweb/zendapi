<?php

namespace App\Controller\Download\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\NoticeManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/download/agency/notice")
 */
class NoticeDownloadController extends AbstractController
{
    private $printer;
    private $userRepository;
    private $noticeRepository;
    private $settingRepository;
    private $noticeManager;
    public function __construct(
        Printer $printer,
        UserRepository $userRepository,
        SettingRepository $settingRepository,
        NoticeRepository $noticeRepository,
        NoticeManager $noticeManager
    ) {
        $this->printer = $printer;
        $this->userRepository = $userRepository;
        $this->noticeRepository = $noticeRepository;
        $this->settingRepository = $settingRepository;
        $this->noticeManager = $noticeManager;
    }


    /**
     * @Route("/{userKey}/{uuid}", name="download_printer_notice", methods={"GET"}, 
     * options={"description"="telecharger le détail d'un avis echeances"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $notice = $this->noticeRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($notice->getAgency());
            $title = "AVIS ECHEANCE N° " . $notice->getCode();
            $invoiceNotices = $this->noticeManager->noticeData($notice);
            $html = $this->renderView('printer/client/notice/find.html.twig', [
                'title' => $title,
                'entete' => $title,
                'notice' => $notice,
                'user' => $user,
                'agency' => $notice->getAgency(),
                'setting' => $setting,
                'invoiceNotices' => $invoiceNotices,
            ]);
            $this->printer->pageA4($html, true, $title);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
