<?php

namespace App\Controller\Printer\Client;

use DateTime;
use App\Utils\Printer;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OwnerManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\DepositRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\WithdrawllRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\OptionWalletRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/owner")
 */
class OwnerPrinterController extends AbstractController
{
    private $printer;
    private $ownerManager;
    private $checkManager;
    private $userRepository;
    private $ownerRepository;
    private $houseRepository;
    private $agencyRepository;
    private $optionRepository;
    private $depositRepository;
    private $settingRepository;
    private $withdrawllRepository;
    public function __construct(
        Printer $printer,
        OwnerManager $ownerManager,
        CheckManager $checkManager,
        UserRepository $userRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        DepositRepository $depositRepository,
        OptionWalletRepository $optionRepository,
        WithdrawllRepository $withdrawllRepository
    ) {
        $this->printer = $printer;
        $this->ownerManager = $ownerManager;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->houseRepository = $houseRepository;
        $this->optionRepository = $optionRepository;
        $this->depositRepository = $depositRepository;
        $this->settingRepository = $settingRepository;
        $this->withdrawllRepository = $withdrawllRepository;
    }
    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_owner", methods={"GET"}, 
     * options={"description"="Imprimer la liste des proprietaires", "permission"="OWNER:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $owners = $this->ownerRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/owner/index.html.twig', [
                'title' => "LISTE DES PROPRIETAIRES",
                'entete' => "LISTE DES PROPRIETAIRES",
                'owners' => $owners,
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
     * @Route("/{agencyKey}/{userKey}/{syndic}/{uuid}", name="show_printer_owner", methods={"GET"}, 
     * options={"description"="Imprimer du détail de proprietaires", "permission"="OWNER:PRINTER:SHOW"},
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
            $owner = $this->ownerRepository->findOneByUuid($data->uuid);
            $qrcode = $owner && $owner->getQrCode() ? $owner->getQrCode()->getNom() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/owner/find.html.twig', [
                'title' => "FICHE DU PROPRIETAIRE " . $owner->getNom(),
                'owner' => $owner,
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

    /**
     * @Route("/statements/{agencyKey}/{userKey}/{uuid}/{dateD}/{dateF}", name="statements_printer_owner", methods={"GET"}, 
     * options={"description"="Imprimer du relevé de compte d'un proprietaire", "permission"="OWNER:PRINTER:SHOW"},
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
            $owner = $this->ownerRepository->findOneByUuid($data->uuid);
            $qrcode = $owner && $owner->getQrCode() ? $owner->getQrCode()->getNom() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $filter = [
                'ownerUuid' => $owner->getUuid(),
                'dateD' => $data->dateD,
                'dateF' => $data->dateF,
            ];
            $statements = $this->ownerManager->getAccountStatements(json_decode(json_encode($filter)));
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
            $html = $this->renderView('printer/client/owner/statements.html.twig', [
                'title' => "RELEVÉ DE COMPTE DU PROPRIETAIRE " . $owner->getNom() .' DU ' . (new DateTime($data->dateD))->format('d-m-Y') . ' AU ' . (new DateTime($data->dateF))->format('d-m-Y'),
                'owner' => $owner,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
                'statements' => $statements,
                'totalC' => $totalC,
                'totalD' => $totalD
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/committees/{agencyKey}/{userKey}/{uuid}/{house}/{dateD}/{dateF}", name="committees_printer_owner", methods={"GET"}, 
     * options={"description"="Imprimer des commissions d'un proprietaire", "permission"="OWNER:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"="", "house"=""})
     */
    public function committees(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $owner = ($data->uuid && $data->uuid !== "null") ? $this->ownerRepository->findOneByUuid($data->uuid) : null;
            $qrcode = $owner && $owner->getQrCode() ? $owner->getQrCode()->getNom() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $filter = [
                'ownerUuid' => $owner ? $owner->getUuid() : null,
                'houseUuid' => $data->house,
                'dateD' => $data->dateD,
                'dateF' => $data->dateF,
                'agency' => $agency->getUuid(),
                'type' => $owner ? 'SELECTED' : 'ALL'
            ];
            $committees = $this->ownerManager->getCommittees(json_decode(json_encode($filter)));
            $title = "COMMISSIONS DU " . (new DateTime($data->dateD))->format('d-m-Y') . ' AU ' . (new DateTime($data->dateF))->format('d-m-Y');
            if ($owner) {
                $title = "COMMISSIONS DE " . $owner->getNom() .' DU ' . (new DateTime($data->dateD))->format('d-m-Y') . ' AU ' . (new DateTime($data->dateF))->format('d-m-Y');
            }
            $html = $this->renderView('printer/client/owner/committee.html.twig', [
                'title' => $title,
                'entete' => $title,
                'owner' => $owner,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
                'committees' => $committees
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/releve/{agencyKey}/{userKey}/{entity}/{dateD}/{dateF}/{house}", name="releve_printer_owner", methods={"GET"}, 
     * options={"description"="Imprimer du relever d'un proprietaire", "permission"="OWNER:PRINTER:RELEVE"},
     * defaults={"agencyKey"="", "userKey"="", "entity"="", "dateD"="", "dateF"=""})
     */
    public function releve(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $owner = ($data->entity && $data->entity !== "null") ? $this->ownerRepository->findOneByUuid($data->entity) : null;
            $house = ($data->house && $data->house !== "null") ? $this->houseRepository->findOneByUuid($data->house) : null;
            $wallet = $owner && $owner->getWallet() ? $owner->getWallet() : null;
            $transactions = $this->optionRepository->findFilter($wallet, $agency, $data, null, $house);
            $setting = $this->settingRepository->findOneByAgency($agency);
            // $title = "RELEVE DE COMPTE DU" . (new DateTime($data->dateD))->format('d-m-Y') . ' AU ' . (new DateTime($data->dateF))->format('d-m-Y');
            $title = "RELEVE DE COMPTE DU" . (($data->dateD) && TypeVariable::is_not_null($data->dateD) ? (new \DateTime($data->dateD))->format('d-m-Y') : "N/A") . ' AU ' . (($data->dateF) &&TypeVariable::is_not_null($data->dateF) ? (new \DateTime($data->dateF))->format('d-m-Y') : "N/A");
            if ($owner) {
                $title = "RELEVE DE COMPTE DE " . $owner->getNom() .' DU ' . (($data->dateD) && TypeVariable::is_not_null($data->dateD) ? (new \DateTime($data->dateD))->format('d-m-Y') : "N/A") . ' AU ' . (($data->dateF) &&TypeVariable::is_not_null($data->dateF) ? (new \DateTime($data->dateF))->format('d-m-Y') : "N/A");
            }
            
            $soldeInitial = 0;
            $totalDebit = 0;
            $totalCredit = 0;
            $totalSolde = 0;
            $array = [];
            
            foreach ($transactions as $key => $item) {
                if ($key === 0) {
                    // First transaction - don't include previous balance in calculation
                    $array[$key]["date"] = $item->getDateO() ? $item->getDateO()->format('Y-m-d') : ($item->getDate() ? $item->getDate()->format('Y-m-d') : null);
                    $array[$key]["libelle"] = $item->getLibelle();
                    $array[$key]["debit"] = $item->getDebit();
                    $array[$key]["credit"] = $item->getCredit();
                    $array[$key]["solde"] = ($item->getCredit() - $item->getDebit());
                    $soldeInitial = $array[$key]["solde"];
                } else {
                    // Subsequent transactions - calculate running balance
                    $array[$key]["date"] = $item->getDateO() ? $item->getDateO()->format('Y-m-d') : ($item->getDate() ? $item->getDate()->format('Y-m-d') : null);
                    $array[$key]["libelle"] = $item->getLibelle();
                    $array[$key]["debit"] = $item->getDebit();
                    $array[$key]["credit"] = $item->getCredit();
                    $array[$key]["solde"] = $soldeInitial + ($item->getCredit() - $item->getDebit());
                    $soldeInitial = $array[$key]["solde"]; // Update running balance for next iteration
                }
                // Accumulate totals
                $totalDebit += $item->getDebit();
                $totalCredit += $item->getCredit();
                $totalSolde = $soldeInitial; 
            }
            $html = $this->renderView('printer/client/owner/releve.html.twig', [
                'title' => $title,
                'entete' => $title,
                'owner' => $owner,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'wallet' => $wallet,
                'list' => $array,
                'totalDebit' => $totalDebit,
                'totalCredit' => $totalCredit,
                'solde' => $totalSolde,
                'transactions' => $transactions
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/transaction/{agencyKey}/{userKey}/{type}/{uuid}", name="depot_retrait_printer_owner", methods={"GET"}, 
     * options={"description"="Imprimer la transaction d un proprietaire", "permission"="OWNER:PRINTER:TRANSACTION"},
     * defaults={"agencyKey"="", "userKey"="", "type"="", "dateD"="", "dateF"=""})
     */
    public function transaction(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $entity = null;
            if ($data->type == "DEPOSIT") {
                $entity = $this->depositRepository->findOneByUuid($data->uuid);
            }else{
                $entity = $this->withdrawllRepository->findOneByUuid($data->uuid);
            }
            $owner = $entity->getOwner();
            $qrcode = $owner && $owner->getQrCode() ? $owner->getQrCode()->getNom() : null;

            $title = $data->type == "DEPOSIT" ? "REÇU DE RETRAIT D'ARGENT" : "REÇU DE DEPOT D'ARGENT";
            $html = $this->renderView('printer/client/owner/transaction.html.twig', [
                'title' => $title,
                'entete' => $title,
                'owner' => $owner,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
                'entity' => $entity
            ]);
            $this->printer->pageA4($html, false, null, 'portrait');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
