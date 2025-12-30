<?php

namespace App\Controller\Printer\Client;

use App\Repository\Client\GroupedContractRepository;
use App\Utils\Printer;
use App\Utils\Convertir;
use App\Entity\Client\Rent;
use App\Helpers\JsonHelper;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/grouped-contract")
 */
class GroupedContractPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $settingRepository;
    private $contractRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        GroupedContractRepository $contractRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->contractRepository = $contractRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printer_grouped_contract", methods={"GET"},
     * options={"description"="Imprimer la liste des contracts groupés", "permission"="CONTRACT:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $contracts = $this->contractRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/grouped-contract/index.html.twig', [
                'title' => "LISTE DES CONTRATS",
                'entete' => "LISTE DES CONTRATS",
                'contracts' => $contracts,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_grouped_contract", methods={"GET"},
     * options={"description"="Imprimer le détails du contrat groupé", "permission"="CONTRACT:PRINTER:SHOW"},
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
            $contract = $this->contractRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $contract && $contract->getQrCode() ? $contract->getQrCode()->getNom() : null;
            $lettre = new Convertir();
            $payeLoyer = $lettre->ConvNumberLetter(($contract->getLoyer() + $contract->getCharge()), 1, 0);
            $payeCaution = $lettre->ConvNumberLetter($contract->getCaution(), 1, 0);
            $payeAvance = $lettre->ConvNumberLetter($contract->getAvance(), 1, 0);
            $title = $contract->getType() === Contract::TYPE['HABITATION'] ? "CONTRAT D'HABITATION" : "CONTRAT COMMERCIAL";
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $periode = "mois";
            if ($contract->getPeriodicite() === Contract::PERIODICITE["ANNUEL"]) {
                $periode = "ans";
            }elseif ($contract->getPeriodicite() === Contract::PERIODICITE["TRIMESTRIEL"]) {
                $periode = "trimestre";
            }elseif ($contract->getPeriodicite() === Contract::PERIODICITE["JOURNALIER"]) {
                $periode = "jours";
            }elseif ($contract->getPeriodicite() === Contract::PERIODICITE["SEMESTRIEL"]) {
                $periode = "semestre";
            }

            $avanceMonth = "";
            $avanceMonths = [];
            foreach ($contract->getRents() as $key => $rent) {
                if ($rent->getType() === Rent::TYPE["AVANCE"]) {
                    $avanceMonths[] = $rent->getMois();  // Collect the months
                }
            }
            if (!empty($avanceMonths)) {
                $avanceMonth = implode(", ", $avanceMonths);  // Join the months with commas
            }

            $avanceText = $avanceMonth;
            $html = $this->renderView('printer/client/grouped-contract/find.html.twig', [
                'title' => $title,
                'entete' => $title,
                'contract' => $contract,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'qrcode' => $qrcode,
                'user' => $user,
                'periode' => $periode,
                'payeLoyer' => $payeLoyer,
                'avanceText' => $avanceText,
                'payeCaution' => $payeCaution,
                'payeAvance' => $payeAvance,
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
