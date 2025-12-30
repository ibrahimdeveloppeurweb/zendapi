<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\Customer;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\MutateRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\FolderTerminateRepository;
use App\Repository\Client\PaymentCustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class CustomerExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $folderRepository;
    private $mutateRepository;
    private $customerRepository;
    private $folderTerminateRepository;
    private $paymentCustomerRepository;
    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        MutateRepository $mutateRepository,
        CustomerRepository $customerRepository,
        FolderCustomerRepository $folderRepository,
        FolderTerminateRepository $folderTerminateRepository,
        PaymentCustomerRepository $paymentCustomerRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->folderRepository = $folderRepository;
        $this->mutateRepository = $mutateRepository;
        $this->customerRepository = $customerRepository;
        $this->folderTerminateRepository = $folderTerminateRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
    }

    /**
     * @Route("/customer/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_customer", methods={"GET"}, 
     * options={"description"="Exporter du détail de client", "permission"="CUSTOMER:EXPORT:LIST"})
     */
    public function customer(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $customers = $this->customerRepository->findFilter($data, $agency);
            $datas = [];
            $entete = [];
            $titre = "LISTE DES CLIENTS";
            $types = ['PARTICULIER', 'ENTREPRISE'];
            foreach ($types as $type) {
                $donnees = [];
                $entete = [
                    $type === 'PARTICULIER' ? 'CODE' : 'CODE',
                    $type === 'PARTICULIER' ? 'CIVILITE' : 'RAISON SOCIALE',
                    $type === 'PARTICULIER' ? 'NOM & PRENOM' : 'TELEPHONE BUREAU',
                    $type === 'PARTICULIER' ? 'SEXE' : 'EMAIL',
                    $type === 'PARTICULIER' ? 'NATURE DE LA PIECE' : 'SIEGE SOCIAL',
                    $type === 'PARTICULIER' ? 'NUMERO DE LA PIECE' : 'CIVILITE',
                    $type === 'PARTICULIER' ? 'DATE D\'EMISSION' : 'NOM & PRENOM',
                    $type === 'PARTICULIER' ? 'DATE D\'EXPIRATION' : 'SEXE',
                    $type === 'PARTICULIER' ? 'CONTACT' : 'CONTACT',
                    $type === 'PARTICULIER' ? 'EMAIL' : 'NATURE DE LA PIECE',
                    $type === 'PARTICULIER' ? 'PERSONNE A CONTACTER' : 'NUMERO DE LA PIECE',
                    $type === 'PARTICULIER' ? 'CONTACT PERSONNE A CONTACTER' : 'DATE D\'EMISSION',
                    'DOIT'
                ];
                $datas[$type]['data'] = [];
                foreach ($customers as $customer) {
                    if ($customer->getType() === Customer::TYPE[$type]) {
                        $donnees = [
                            $type === 'PARTICULIER' ? $customer->getCode() : $customer->getCode(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getCivilite() : $customer->getNom()) : $customer->getNom(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getNom() : $customer->getTelephone()) : $customer->getTelephone(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getSexe() : $customer->getEmail()) : $customer->getEmail(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getNaturePiece() : $customer->getSiegeSocial()) : $customer->getSiegeSocial(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getNumPiece() : $customer->getCivilite()) : $customer->getCivilite(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  ($customer->getDateEmission() ? $customer->getDateEmission()->format('d-m-Y'): '' ) : $customer->getNomResponsable()) : $customer->getNomResponsable(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  ($customer->getDateExpirePiece() ? $customer->getDateExpirePiece()->format('d-m-Y') : '') : $customer->getSexe()) : $customer->getSexe(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getTelephone() : $customer->getTelephone()) : $customer->getTelephone(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getEmail()  : $customer->getNumPiece()) : $customer->getNumPiece(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getNomUrgence(): $customer->getNumPiece()) : $customer->getNumPiece(),
                            $type === 'PARTICULIER' ? ($customer->getType() === 'PARTICULIER' ?  $customer->getContactUrgence() : ($customer->getDateEmission() ? $customer->getDateEmission()->format('d-m-Y') : '')) : $customer->getDateEmission()->format('d-m-Y'),
                            number_format($customer->getImpaye(), 0, ' ', ' ')
                        ];
                        $datas[$type]['data'][] = $donnees;
                    }
                }
                $datas[$type]['colonne'] = $this->excelHelper->colonne(count($entete));
                $datas[$type]['entete'] = $entete;
                $datas[$type]['type'] = $type;
            }

            $datas = json_decode(json_encode($datas));
            return $this->excelHelper->exportType($datas, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/folder/customer/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_folder_customer", methods={"GET"}, 
     * options={"description"="Exporter du détail de dossier", "permission"="FOLDER:EXPORT:LIST"})
     */
    public function folder(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $folders = $this->folderRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES DOSSIERS";
            $entete = [
                'PROJET (LOTI, PROMO, BIEN)',
                'N° DOSSIER',
                'DATE D\'OUVERTURE',
                'CODE CLIENT',
                'CLIENT',
                'E-MAIL',
                'CONTACT',
                'MONTANT'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($folders as $folder) {
                $data = [
                    $folder->getProjet(),
                    $folder->getCode(),
                    $folder->getDate()->format('d-m-Y'),
                    $folder->getCustomer()->getCode(),
                    $folder->getCustomer()->getNom(),
                    $folder->getCustomer()->getEmail(),
                    $folder->getCustomer()->getTelephone(),
                    number_format($folder->getMontant(), 0, ' ', ' ')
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
     * @Route("/payment/customer/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_payment_customer", methods={"GET"}, 
     * options={"description"="Exporter du détail de paiement de dossier", "permission"="PAYMENTCUSTOMER:EXPORT:LIST"})
     */
    public function payment(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentCustomerRepository->findFilter($data, null, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES PAIEMENTS CLIENTS";
            $entete = [
                'CODE',
                'MONTANT DU DOSSIER',
                'REGLER PAR',
                'MONTANT ',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($payments as $payment) {
                $data = [
                    $payment->getCode(),
                    number_format($payment->getInvoice()->getMontant(), 0, ' ', ' '),
                    $payment->getEffectue(),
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
     * @Route("/mutate/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_mutate", methods={"GET"}, 
     * options={"description"="Exporter du détail de mutation", "permission"="MUTATE:EXPORT:LIST"})
     */
    public function mutate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $mutates = $this->mutateRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES MUTATIONS";
            $entete = [
                'CODE',
                'CLIENT',
                'CHARGE AFFAIRE',
                'ETAT',
                'MONTANT',
                'MOTIF',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($mutates as $mutate) {
                $data = [
                    $mutate->getCode(),
                    $mutate->getFolder()->getCustomer()->getNom(),
                    $mutate->getFolder()->getCharge(),
                    $mutate->getEtat(),
                    number_format($mutate->getMontant(), 0, ' ', ' '),
                    $mutate->getFolder()->getMotif(),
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
     * @Route("/folder/terminate/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_folder_terminate", methods={"GET"}, 
     * options={"description"="Exporter du détail de dossier résilier", "permission"="FOLDERTERMINATE:EXPORT:LIST"})
     */
    public function folderTerminate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $terminates = $this->folderTerminateRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES DOSSIERS RESILIERS";
            $entete = [
                'CODE',
                'CLIENT',
                'DOSSIER',
                'MONTANT DES BIENS',
                'MONTANT AGENCE',
                'DATE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($terminates as $terminate) {
                $data = [
                    $terminate->getCode(),
                    $terminate->getFolder()->getCustomer()->getSearchableTitle(),
                    $terminate->getFolder()->getLibelle(),
                    number_format($terminate->getFolder()->getMontantBien(), 0, ' ', ' '),
                    number_format($terminate->getMontantAgence(), 0, ' ', ' '),
                    $terminate->getDate()->format('d-m-Y'),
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