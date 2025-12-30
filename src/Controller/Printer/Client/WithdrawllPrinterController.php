<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/withdrawll")
 */
class WithdrawllPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $withdrawllRepository;
    private $agencyRepository;
    private $settingRepository;
    
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        WithdrawllRepository $withdrawllRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->withdrawllRepository = $withdrawllRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{dateD}/{dateF}", 
     * name="index_printer_withdrawll", methods={"GET"}, 
     * options={"description"="Imprimer la liste des retraits d'argent", "permission"="WITHDRALL:PRINTER:LIST"})
     */
    public function index(Request $request)
    { 
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $withdrawlls = $this->withdrawllRepository->findFilter($data->type, $data->dateD, $data->dateF, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            
            $html = $this->renderView('printer/client/withdrawll/index.html.twig', [
                'title' => "LISTE DES RETRAITS D'ARGENT",
                'entete' => "LISTE DES RETRAITS D'ARGENT",
                'withdrawlls' => $withdrawlls,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_withdrawll", methods={"GET"}, 
     * options={"description"="Imprimer le détail d'un retrait d'argent", "permission"="WITHDRALL:PRINTER:SHOW"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $withdrawll = $this->withdrawllRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $withdrawll && $withdrawll->getQrCode() ? $withdrawll->getQrCode()->getNom() : null;
            
            $html = $this->renderView('printer/client/withdrawll/find.html.twig', [
                'title' => "RETRAIT N° " . $withdrawll->getCode(),
                'entete' => "RETRAIT N° " . $withdrawll->getCode(),
                'withdrawll' => $withdrawll,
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
