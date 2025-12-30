<?php

namespace App\Controller\Export\Admin;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Admin\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Admin\PaymentBillRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Admin\SubscriptionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export/admin")
 */
class AgencyExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $billRepository;
    private $agencyRepository;
    private $paymentRepository;
    private $subscriptionRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        BillRepository $billRepository,
        AgencyRepository $agencyRepository,
        PaymentBillRepository $paymentRepository,
        SubscriptionRepository $subscriptionRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->billRepository = $billRepository;
        $this->agencyRepository = $agencyRepository;
        $this->paymentRepository = $paymentRepository;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    /**
     * @Route("/agency/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}",  
     * name="export_admin_agency", methods={"GET"}, 
     * options={"description"="Exporter du détail de client", "permission"="AGENCY:EXPORT:LIST"})
     */
    public function agency(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $agencys = $this->agencyRepository->findFilter($data);
            $excel = new Spreadsheet();
            $titre = "LISTE DES CLIENTS";
            $entete = [
                'CODE',
                'TYPE D\'USAGE',
                'NOM & PRENOMS',
                'RESPONSABLE',
                'AGREE',
                'CONTACT',
                'EMAIL',
                'DOMICILE',
                'VILLE',
                'COMMUNE',
                'QUARTIER',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($agencys as $agency) {
                $data = [
                    $agency->getCode(),
                    $agency->getType(),
                    $agency->getNom(),
                    $agency->getResponsable(),
                    $agency->getAgree(),
                    $agency->getContact(),
                    $agency->getEmail(),
                    $agency->getDomicile(),
                    $agency->getVille(),
                    $agency->getCommune(),
                    $agency->getQuartier(),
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
     * @Route("/bill/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="export_admin_bill", methods={"GET"}, 
     * options={"description"="Exporter du détail de facture", "permission"="BILL:EXPORT:LIST"})
     */
    public function bill(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $bills = $this->billRepository->findFilter($data, null);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES FACTURES";
            $entete = [
                'CODE',
                'CLIENT',
                'DATE',
                'ETAT',
                'MONTANT',
                'PAYE',
                'IMPAYE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($bills as $bill) {
                $data = [
                    $bill->getCode(),
                    $bill->getAgency()->getNom(),
                    $bill->getDate()->format('d-m-Y'),
                    $bill->getEtat(),
                    number_format($bill->getMontant(), 0, ' ', ' '),
                    number_format($bill->getPaye(), 0, ' ', ' '),
                    number_format($bill->getImpaye(), 0, ' ', ' '),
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
     * @Route("/payment/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="export_admin_payment", methods={"GET"}, 
     * options={"description"="Exporter du détail de paiement", "permission"="PAYMENT:EXPORT:LIST"})
     */
    public function payment(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepository->findFilter($data, null);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES PAIMENTS";
            $entete = [
                'CODE',
                'CLIENT',
                'FORMULE',
                'DATE',
                'ETAT',
                'MODE DE PAYMENT',
                'EFFECTUE PAR',
                'TIERS',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($payments as $payment) {
                $data = [
                    $payment->getCode(),
                    $payment->getBill()->getAgency()->getSearchableTitle(),
                    $payment->getBill()->getAgency()->getFormule()->getLibelle(),
                    $payment->getDate()->format('d-m-Y'),
                    $payment->getEtat(),
                    $payment->getMode(),
                    $payment->geteffectue(),
                    $payment->getTiers(),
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
     * @Route("/subscription/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="export_admin_subscription", methods={"GET"}, 
     * options={"description"="Exporter du détail de réabonnement", "permission"="SUBSCRIPTION:EXPORT:LIST"})
     */
    public function subscription(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $subscriptions = $this->subscriptionRepository->findFilter($data, null);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES REABONNEMENTS";
            $entete = [
                'CODE',
                'CLIENT',
                'LIBELLE',
                'TYPE',
                'FORMULE',
                'ETAT',
                'MONTANT',
                'DATE',
                'ECHEANCE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($subscriptions as $subscription) {
                $data = [
                    $subscription->getCode(),
                    $subscription->getAgency()->getNom(),
                    $subscription->getLibelle(),
                    $subscription->getType(),
                    $subscription->getPackage()->getLibelle(),
                    $subscription->getEtat(),
                    number_format($subscription->getMontant(), 0, ' ', ' '),
                    $subscription->getDate()->format('d-m-Y'),
                    $subscription->getEcheance()->format('d-m-Y'),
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