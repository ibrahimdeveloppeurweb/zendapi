<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Entity\Client\Tenant;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RentRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\RenewRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\PenalityRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\InventoryRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class TenantExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $rentRepository;
    private $renewRepository;
    private $noticeRepository;
    private $agencyRepository;
    private $tenantRepository;
    private $paymentRepository;
    private $invoiceRepository;
    private $penalityRepository;
    private $contractRepository;
    private $inventoryRepository;
    private $terminateRepository;
    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        RentRepository $rentRepository,
        RenewRepository $renewRepository,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository,
        TenantRepository $tenantRepository,
        InvoiceRepository $invoiceRepository,
        PaymentRepository $paymentRepository,
        PenalityRepository $penalityRepository,
        ContractRepository $contractRepository,
        InventoryRepository $inventoryRepository,
        TerminateRepository $terminateRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->rentRepository = $rentRepository;
        $this->renewRepository = $renewRepository;
        $this->noticeRepository = $noticeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->tenantRepository = $tenantRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->paymentRepository = $paymentRepository;
        $this->penalityRepository = $penalityRepository;
        $this->contractRepository = $contractRepository;
        $this->inventoryRepository = $inventoryRepository;
        $this->terminateRepository = $terminateRepository;
    }

    /**
     * @Route("/tenant/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_tenant", methods={"GET"}, 
     * options={"description"="Exporter du détail de locataires", "permission"="TENANT:EXPORT:LIST"})
     */
    public function tenant(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $tenants = $this->tenantRepository->findFilter($data, $agency);
            $datas = [];
            $entete = [];
            $titre = "LISTE DES LOCATAIRES";
            $types = ['PARTICULIER', 'ENTREPRISE'];
            foreach ($types as $type) {
                $donnees = [];
                $entete = [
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
                    'DOIT',
                    'TYPE'
                ];
                $datas[$type]['data'] = [];                
                foreach ($tenants as $tenant) {
                    if ($tenant->getType() === Tenant::TYPE[$type]) {                      
                        $donnees = [
                            $type === 'PARTICULIER' ? $tenant->getCivilite() : $tenant->getNom(),
                            $type === 'PARTICULIER' ? $tenant->getNom() : $tenant->getTelephone(),
                            $type === 'PARTICULIER' ? $tenant->getSexe() : $tenant->getEmail(),
                            $type === 'PARTICULIER' ? $tenant->getNaturePiece() : $tenant->getSiegeSocial(),
                            $type === 'PARTICULIER' ? $tenant->getNumPiece() : $tenant->getCivilite(),
                            $type === 'PARTICULIER' ? $tenant->getDateEmission()->format('d-m-Y') : $tenant->getNomResponsable(),
                            $type === 'PARTICULIER' ? $tenant->getDateExpirePiece()->format('d-m-Y') : $tenant->getSexe(),
                            $type === 'PARTICULIER' ? $tenant->getTelephone() : $tenant->getTelephone(),
                            $type === 'PARTICULIER' ? $tenant->getEmail() : $tenant->getNumPiece(),
                            $type === 'PARTICULIER' ? $tenant->getNomUrgence() : $tenant->getNumPiece(),
                            $type === 'PARTICULIER' ? $tenant->getContactUrgence() : $tenant->getDateEmission()->format('d-m-Y'),
                            number_format($tenant->getImpaye(), 0, ' ', ' '),
                            $tenant->getType()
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
     * @Route("/contract/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_contract", methods={"GET"}, 
     * options={"description"="Exporter du détail de contrats", "permission"="CONTRACT:EXPORT:LIST"})
     */
    public function contract(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $contracts = $this->contractRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES CONTRATS";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'LOCATIVE',
                'NBR DE MOIS DE CAUTION',
                'MONTANT CAUTION',
                'NBR DE MOIS D\'AVANCE',
                'MONTANT AVANCE',
                'TYPE DE CONTRAT',
                'DATE DE SIGNATURE',
                'DATE D\'ENTREE',
                'DATE DE FIN',
                'PENALITE CAS DE RETARD %',
                'LIMITE DE PAIEMENT',
                'MORATOIRE SUR FACTURE D\'ENTREE',
                'RENOUVELLEMENT TACITE',
                'PERIODICITE'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($contracts as $contract) {
                $data = [
                    $contract->getCode(),
                    $contract->getTenant()->getNom(),
                    $contract->getRental()->getPorte(),
                    $contract->getMoisCaution(),
                    number_format($contract->getCaution(), 0, ' ', ' '),
                    $contract->getMoisAvance(),
                    number_format($contract->getAvance(), 0, ' ', ' '),
                    $contract->getType(),
                    $contract->getDateSign()->format('d-m-Y'),
                    $contract->getDateEntr()->format('d-m-Y'),
                    $contract->getDateFin()->format('d-m-Y'),
                    number_format($contract->getPrcRetard(), 0, ' ', ' '),
                    $contract->getLimite(),
                    $contract->getMoratoire(),
                    $contract->getRenouveler(),
                    $contract->getPeriodicite(),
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
     * @Route("/payment/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_payment", methods={"GET"}, 
     * options={"description"="Exporter du détail de paiement", "permission"="PAYMENT:EXPORT:LIST"})
     */
    public function payment(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES PAIEMENTS";
            $entete = [
                'N°',
                'CODE',
                'FACTURE',
                'LOCATAIRE',
                'LOCATIVE',
                'DATE',
                'MODE',
                'MONTANT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);            
            $j = 2;
            foreach ($payments as $key => $payment) {
                $data = [
                    $key + 1,
                    $payment->getCode(),
                    $payment->getInvoice()->getLibelle(),
                    $payment->getInvoice()->getContract()->getTenant()->getSearchableTitle(),
                    $payment->getInvoice()->getContract()->getRental()->getLibelle(),
                    $payment->getDate()->format('d-m-Y'),
                    $payment->getMode(),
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
     * @Route("/rent/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_rent", methods={"GET"}, 
     * options={"description"="Exporter du détail de loyer", "permission"="RENT:EXPORT:LIST"})
     */
    public function rent(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $rents = $this->rentRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES LOYERS";
            $entete = [
                'CODE ',
                'LOCATAIRE',
                'LOCATIVE',
                'DATE',
                'LOYER',
                'CHARGE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($rents as $rent) {
                $data = [
                    $rent->getCode(),
                    $rent->getContract()->getTenant()->getSearchableTitle(),
                    $rent->getContract()->getRental()->getPorte(),
                    $rent->getDate()->format('d-m-Y'),
                    number_format($rent->getLoyer(), 0, ' ', ' '),
                    number_format($rent->getCharge(), 0, ' ', ' '),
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
     * @Route("/penality/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_penality", methods={"GET"}, 
     * options={"description"="Exporter du détail de pénalité", "permission"="PENALITY:EXPORT:LIST"})
     */
    public function penality(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $penalities = $this->penalityRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES PENALITES";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'CONTRAT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($penalities as $penalitie) {
                $data = [
                    $penalitie->getCode(),
                    $penalitie->getInvoice()->getContract()->getTenant()->getSearchableTitle(),
                    $penalitie->getInvoice()->getContract()->getType(),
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
     * @Route("/invoice/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_invoice", methods={"GET"}, 
     * options={"description"="Exporter du détail de facture", "permission"="INVOICE:EXPORT:LIST"})
     */
    public function invoice(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $invoices = $this->invoiceRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES FACTURES";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'CONTRAT',
                'LIBELLE',
                'DATE',
                'ECHEANCE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($invoices as $invoice) {
                $data = [
                    $invoice->getCode(),
                    $invoice->getContract()->getTenant()->getSearchableTitle(),
                    $invoice->getContract()->getType(),
                    $invoice->getLibelle(),
                    $invoice->getDate()->format('d-m-Y'),
                    $invoice->getEcheance(),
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
     * @Route("/notice/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_notice", methods={"GET"}, 
     * options={"description"="Exporter du détail d'avis", "permission"="NOTICE:EXPORT:LIST"})
     */
    public function notice(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $notices = $this->noticeRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES AVIS";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'LOCATIVE',
                'CONTRAT',
                'LOYER',
                'MONTANT',
                'PAYE',
                'IMPAYE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($notices as $notice) {
                $data = [
                    $notice->getCode(),
                    $notice->getContract()->getTenant()->getSearchableTitle(),
                    $notice->getContract()->getRental()->getPorte(),
                    $notice->getContract()->getType(),
                    $notice->getRent()->getMois(),
                    number_format($notice->getMontant(), 0, ' ', ' '),
                    number_format($notice->getPaye(), 0, ' ', ' '),
                    number_format($notice->getImpaye(), 0, ' ', ' '),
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
     * @Route("/inventory/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_inventory", methods={"GET"}, 
     * options={"description"="Exporter du détail de etat des lieux", "permission"="INVENTORY:EXPORT:LIST"})
     */
    public function inventory(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $inventories = $this->inventoryRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES ETATS DES LIEUX";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'CONTRAT',
                'DATE D\'ETABLISSEMENT',
                'TYPE D\'ETAT',
                'ETAT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($inventories as $inventory) {
                $data = [
                    $inventory->getCode(),
                    $inventory->getContract()->getTenant()->getSearchableTitle(),
                    $inventory->getContract()->getType(),
                    $inventory->getDate()->format('d-m-Y'),
                    $inventory->getType(),
                    $inventory->getEtat()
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
     * @Route("/renew/contract/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_renew_contract", methods={"GET"}, 
     * options={"description"="Exporter du détail de rénouvellements", "permission"="RENEW:EXPORT:LIST"})
     */
    public function renew(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $renews = $this->renewRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES RENOUVELLEMENTS";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'CONTRAT',
                'DATE DE FIN PRECEDENT',
                'DATE DE FIN',
                'DATE',
                'LOYER',
                'CHARGE',
                'PENALITE EN CAS DE RETARD %',
                'LIMITE DE PAYMENT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($renews as $renew) {
                $data = [
                    $renew->getCode(),
                    $renew->getContract()->getTenant()->getSearchableTitle(),
                    $renew->getContract()->getType(),
                    $renew->getPDateFin()->format('d-m-Y'),
                    $renew->getDateFin()->format('d-m-Y'),
                    $renew->getDate()->format('d-m-Y'),
                    number_format($renew->getLoyer(), 2, ' ', ','),
                    number_format($renew->getCharge(), 2, ' ', ','),
                    $renew->getPrcRetard(),
                    $renew->getPLimite(),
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
     * @Route("/terminate/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_terminate", methods={"GET"}, 
     * options={"description"="Exporter du détail de résiliation", "permission"="TERMINATE:EXPORT:LIST"})
     */
    public function terminate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $terminates = $this->terminateRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES RESILIATIONS";
            $entete = [
                'CODE',
                'LOCATAIRE',
                'CONTRAT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($terminates as $terminate) {
                $data = [
                    $terminate->getCode(),
                    $terminate->getContract()->getTenant()->getNom(),
                    $terminate->getContract()->getType(),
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