<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TreasuryManager;
use App\Repository\Client\DayRepository;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\SupplyRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\PaymentFundingRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class TreasuryExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $dayRepository;
    private $userRepository;
    private $spentRepository;
    private $treasuryManager;
    private $agencyRepository;
    private $supplyRepository;
    private $treasuryRepository;
    private $paymentFundingRepository;
    private $paymentRepaymentRepository;
    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        DayRepository $dayRepository,
        UserRepository $userRepository,
        SpentRepository $spentRepository,
        TreasuryManager $treasuryManager,
        AgencyRepository $agencyRepository,
        SupplyRepository $supplyRepository,
        TreasuryRepository $treasuryRepository,
        PaymentFundingRepository $paymentFundingRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->dayRepository = $dayRepository;
        $this->userRepository = $userRepository;
        $this->spentRepository = $spentRepository;
        $this->treasuryManager = $treasuryManager;
        $this->agencyRepository = $agencyRepository;
        $this->supplyRepository = $supplyRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
    }

    /**
     * @Route("/treasury/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_treasury", methods={"GET"}, 
     * options={"description"="Exporter du détail de trésorerie", "permission"="TREASURY:EXPORT:LIST"})
     */
    public function treasury(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $treasurys = $this->treasuryRepository->findFilter($data, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES TRESORERIES";
            $entete = [
                'TYPE',
                'LIBELLE',
                'SEUIL MIN',
                'SEUIL MAX',
                'GERANT',
                'VALIDATEUR'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($treasurys as $treasury) {
                $data = [
                    $treasury->getCode(),
                    $treasury->getNom(),
                    $treasury->getType(),
                    $treasury->getGerant()->getNom(),
                    $treasury->getSeuilMin(),
                    $treasury->getSeuilMax()
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/supply/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_supply", methods={"GET"}, 
     * options={"description"="Exporter du détail de approvissionnement", "permission"="SUPPLY:EXPORT:LIST"})
     */
    public function supply(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $supplys = $this->supplyRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES APPROVISSIONNEMNTS";
            $entete = [
                'CODE',
                'TRESORERIE EMMETTRICE',
                'TRESORERIE RECEPTRICE',
                'LIBELLE',
                'MOTIF',
                'MODE',
                'DATE',
                'MONTANT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($supplys as $supply) {
                $data = [
                    $supply->getCode(),
                    $supply->getEmetteur(),
                    $supply->getRecepteur(),
                    $supply->getLibelle(),
                    $supply->getMotif(),
                    $supply->getMode(),
                    $supply->getDate()->format('d-m-Y'),
                    number_format($supply->getMontant(), 0, ' ', ' '),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/day/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_day", methods={"GET"}, 
     * options={"description"="Exporter du détail de journée", "permission"="DAY:EXPORT:LIST"})
     */
    public function day(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $days = $this->dayRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES JOURNEES";
            $entete = [
                'CODE',
                'TRESORERIE',
                'SOLDE INITIAL',
                'SOLDE FINAL',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($days as $day) {
                $data = [
                    $day->getCode(),
                    $day->getTreasury()->getNom(),
                    number_format($day->getSoldeI(), 0, ' ', ' '),
                    number_format($day->getSoldeF(), 0, ' ', ' '),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/funding/payment/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_funding_payment", methods={"GET"}, 
     * options={"description"="Exporter du détail de financement", "permission"="FUNDINGPAYMENT:EXPORT:LIST"})
     */
    public function payment(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentFundingRepository->findFilter($data, null, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES FINANCEMENTS";
            $entete = [
                'CODE',
                'N FACTURE',
                'ETAT',
                'DATE',
                'MONTANT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($payments as $payment) {
                $data = [
                    $payment->getCode(),
                    $payment->getInvoice()->getCode(),
                    $payment->getEtat(),
                    $payment->getDate()->format('d-m-Y'),
                    number_format($payment->getMontant(), 0, ' ', ' '),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/spent/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_spent", methods={"GET"}, 
     * options={"description"="Exporter du détail de depense", "permission"="SPENT:EXPORT:LIST"})
     */
    public function spent(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $spents = $this->spentRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES DEPENSES";
            $entete = [
                'CODE',
                'TRESORERIE',
                'DATE',
                'ETAT',
                'STATUS',
                'MONTANT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($spents as $spent) {
                $data = [
                    $spent->getCode(),
                    $spent->getTreasury()->getNom(),
                    $spent->getDate()->format('d-m-Y'),
                    $spent->getEtat(),
                    $spent->getStatus(),
                    number_format($spent->getMontant(), 0, ' ', ' '),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/repayment/payment/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_repayment_payment", methods={"GET"}, 
     * options={"description"="Exporter du détail de reversement", "permission"="REPAYMENTPAYMENT:EXPORT:LIST"})
     */
    public function repayment(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $repayments = $this->paymentRepaymentRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES REVERSEMENTS";
            $entete = [
                'CODE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($repayments as $repayment) {
                $data = [
                    $repayment->getCode(),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/statements/{agencyKey}/{userKey}/{uuid}/{dateD}/{dateF}", 
     * name="export_statements", methods={"GET"}, 
     * options={"description"="Exporter le relévé du compte d'une trésorerie", "permission"="STATEMENTS:EXPORT:LIST"})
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
            $filter = [
                'treasuryUuid' => $treasury->getUuid(),
                'dateD' => $data->dateD,
                'dateF' => $data->dateF,
            ];
            $statements = $this->treasuryManager->getAccountStatements(json_decode(json_encode($filter)));
            
            $excel = new Spreadsheet();
            $titre = "RELEVÉ DE COMPTE";
            $entete = [
                'DATE',
                'DÉSIGNATION',
                'RECETTE',
                'DÉPENSE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);
            
            $j = 2;
            foreach ($statements as $statement) {
                $data = [
                    $statement['date']->format('d-m-Y'), // Accéder à l'objet DateTime
                    $statement['libelle'], // Accéder directement aux valeurs du tableau
                    ($statement['type'] == 'CREDIT') ? $statement['montant'] : '',
                    ($statement['type'] == 'DEBIT') ? $statement['montant'] : '',
                    $statement['montant'],
                    number_format($statement['montant'], 0, ' ', ' '),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}