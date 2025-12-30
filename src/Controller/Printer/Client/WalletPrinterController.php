<?php

namespace App\Controller\Printer\Client;

use DateTime;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Dashboard\DashboardManager;
use App\Repository\Client\WalletRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/wallet")
 */
class WalletPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $dashboardManager;
    private $walletRepository;
    private $agencyRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        DashboardManager $dashboardManager,
        AgencyRepository $agencyRepository,
        WalletRepository $walletRepository,
        SettingRepository $settingRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->dashboardManager = $dashboardManager;
        $this->walletRepository = $walletRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}/{type}/{dateD}/{dateF}", 
     * name="wallet_index_printer", methods={"GET"}, 
     * options={"description"="Imprimer la liste des transaction sur un wallet", "permission"="WALLET:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $datas = $this->dashboardManager->wallet($data, $agency, null);
            $title = "LISTE DES TRANSACTIONS DU PORTEFEUILLE";
             
            if ($data->type == "SOLDE_AGENCY") {
                $title = "LISTES DE TOUTES LES TRANSACTIONS";
            } elseif ($data->type == "COMMISSION_LOYER") {
                $title = "LISTES DES COMMISSIONS SUR LOYER";
            }  elseif ($data->type == "CAUTION_AGENCY") {
                $title = "LISTES DES CAUTIONS";
            }  elseif ($data->type == "TVA_COMMISSION_AGENCY") {
                $title = "LISTES DES IMPOTS SUR COMMISSIONS";
            }  elseif ($data->type == "DEPENSE_AGENCY") {
                $title = "LISTES DES DESPENSES";
            }  elseif ($data->type == "CIE_SODECI_AGENCY") {
                $title = "LISTES DES CAUTIONS CIE ET SODECIE";
            }  elseif ($data->type == "HONORAIRE_AGENCE_AGENCY") {
                $title = "LISTES DES HONORAIRES";
            }   elseif ($data->type == "TIMBRES_FISCAUX_AGENCY") {
                $title = "LISTES DES TIMBRES FISCAUX";
            }   elseif ($data->type == "DROIT_ENREGISTREMENT_AGENCY") {
                $title = "LISTES DES DROITS D ENREGISTREMENTS";
            }   elseif ($data->type == "FRAIS_DOSSIER_AGENCY") {
                $title = "LISTES DES FRAIS DE DOSSIER";
            }   elseif ($data->type == "FRAIS_ASSURANCE_AGENCY") {
                $title = "LISTES DES FRAIS D ASSURANCES";
            }   elseif ($data->type == "AUTRE_AGENCY") {
                $title = "AUTRES TRANSACTIONS";
            } 
            

            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/wallet/index.html.twig', [
                'title' => $title,
                'entete' => $title,
                'datas' => $datas,
                'user' => $user,
                'form' => $data,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_wallet", methods={"GET"}, 
     * options={"description"="Imprimer du détail du portefeuille", "permission"="WALLET:PRINTER:SHOW"},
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
            $wallet = $this->walletRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/wallet/wallet.html.twig', [
                'title' => "RELEVER DE COMPTE",
                'entete' => "RELEVER DE COMPTE",
                'user' => $user,
                'agency' => $agency,
                'wallet' => $wallet,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

}
