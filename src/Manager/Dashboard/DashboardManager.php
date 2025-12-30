<?php

namespace App\Manager\Dashboard;

use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Helpers\DateHelper;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Rental;
use App\Helpers\AgencyHelper;
use App\Entity\Client\Invoice;
use App\Entity\Client\Mandate;
use App\Entity\Client\Payment;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\PaymentCustomer;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\DayRepository;
use App\Repository\Client\LotRepository;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\RentRepository;
use Doctrine\Common\Collections\Criteria;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OffreRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\RenewRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\TicketRepository;
use App\Repository\Client\DepositRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\ProviderRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\InventoryRepository;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Client\FundRequestRepository;
use App\Repository\Client\ReservationRepository;
use App\Repository\Client\SubdivisionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\OptionWalletRepository;
use App\Repository\Client\InvoiceFolderRepository;
// use App\Repository\Client\PaymentPreservationRepository;
use Symfony\Component\Validator\Constraints\Count;
use App\Repository\Client\EcheanceFolderRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\PaymentFundingRepository;
use App\Repository\Client\FolderTerminateRepository;
use App\Repository\Client\PaymentCustomerRepository;
use App\Repository\Client\ActionCommercialRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use App\Repository\Client\InvoicePreservationRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DashboardManager
{
    /** @var User */
    private $user;
    private $dayRepository;
    private $lotRepository;
    private $optionWaRepository;
    private $userRepository;
    private $rentRepository;
    private $homeRepository;
    private $billRepository;
    private $offreRepository;
    private $spentRepository;
    private $ownerRepository;
    private $houseRepository;
    private $renewRepository;
    private $tenantRepository;
    private $rentalRepository;
    private $supplyRepository;
    private $folderRepository;
    private $contraintManager;
    private $mandateRepository;
    private $invoiceRepository;
    private $paymentRepository;
    private $customerRepository;
    private $contractRepository;
    private $prospectRepository;
    private $treasuryRepository;
    private $providerRepository;
    private $inventoryRepository;
    private $promotionRepository;
    private $terminateRepository;
    private $repaymentRepository;
    private $reservationRepository;
    private $subdivisionRepository;
    private $fundRequestRepository;
    private $constructionRepository;
    private $invoiceFolderRepository;
    private $paymentFundingRepository;
    private $paymentCustomerRepository;
    private $paymentRepaymentRepository;
    private $echeancierFolderRepository;
    private $folderTerminateRepository;
    private $ticketRepository;
    private $actionRepository;
    private $invoicePreRepository;
    private $depositRepository;
    private $withdrawRepository;
    // private $paymentPreservationRepository;
    public function __construct(
        DayRepository $dayRepository,
        LotRepository $lotRepository,
        HomeRepository $homeRepository,
        RentRepository $rentRepository,
        UserRepository $userRepository,
        BillRepository $billRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        SpentRepository $spentRepository,
        RenewRepository $renewRepository,
        ContraintManager $contraintManager,
        TenantRepository $tenantRepository,
        RentalRepository $rentalRepository,
        SupplyRepository $supplyRepository,
        TokenStorageInterface $tokenStorage,
        MandateRepository $mandateRepository,
        InvoiceRepository $invoiceRepository,
        PaymentRepository $paymentRepository,
        ProviderRepository $providerRepository,
        ContractRepository $contractRepository,
        CustomerRepository $customerRepository,
        TreasuryRepository $treasuryRepository,
        InventoryRepository $inventoryRepository,
        RepaymentRepository $repaymentRepository,
        PromotionRepository $promotionRepository,
        TerminateRepository $terminateRepository,
        FolderCustomerRepository $folderRepository,
        FundRequestRepository $fundRequestRepository,
        SubdivisionRepository $subdivisionRepository,
        ReservationRepository $reservationRepository,
        ConstructionRepository $constructionRepository,
        InvoiceFolderRepository $invoiceFolderRepository,
        PaymentFundingRepository $paymentFundingRepository,
        PaymentCustomerRepository $paymentCustomerRepository,
        EcheanceFolderRepository $echeancierFolderRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository,

        OptionWalletRepository $optionWaRepository,
        OffreRepository $offreRepository,
        ProspectRepository $prospectRepository,
        FolderTerminateRepository $folderTerminateRepository,
        TicketRepository $ticketRepository,
        ActionCommercialRepository $actionRepository,
        DepositRepository $depositRepository,
        WithdrawllRepository $withdrawRepository,
        InvoicePreservationRepository $invoicePreRepository
        // PaymentPreservationRepository $paymentPreservationRepository
    ) {
        $this->dayRepository = $dayRepository;
        $this->lotRepository = $lotRepository;
        $this->rentRepository = $rentRepository;
        $this->userRepository = $userRepository;
        $this->homeRepository = $homeRepository;
        $this->billRepository = $billRepository;
        $this->spentRepository = $spentRepository;
        $this->offreRepository = $offreRepository;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->renewRepository = $renewRepository;
        $this->contraintManager = $contraintManager;
        $this->supplyRepository = $supplyRepository;
        $this->folderRepository = $folderRepository;
        $this->rentalRepository = $rentalRepository;
        $this->tenantRepository = $tenantRepository;
        $this->mandateRepository = $mandateRepository;
        $this->paymentRepository = $paymentRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->prospectRepository = $prospectRepository;
        $this->customerRepository = $customerRepository;
        $this->providerRepository = $providerRepository;
        $this->contractRepository = $contractRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->terminateRepository = $terminateRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->promotionRepository = $promotionRepository;
        $this->inventoryRepository = $inventoryRepository;
        $this->fundRequestRepository = $fundRequestRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->reservationRepository = $reservationRepository;
        $this->constructionRepository = $constructionRepository;
        $this->invoiceFolderRepository = $invoiceFolderRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
        $this->echeancierFolderRepository = $echeancierFolderRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
        $this->folderTerminateRepository = $folderTerminateRepository;
        $this->optionWaRepository = $optionWaRepository;
        $this->ticketRepository = $ticketRepository;
        $this->actionRepository = $actionRepository;
        $this->invoicePreRepository = $invoicePreRepository; 
        $this->depositRepository = $depositRepository; 
        $this->withdrawRepository = $withdrawRepository; 

        // $this->paymentPreservationRepository = $paymentPreservationRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Tableau pbord principal
     * @param object $data
     * @param Agency $agency
     */
    public function principal(object $data, Agency $agency, $uuid){
     
        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        
        $mois = $this->dateRow($dateD, $dateF);
        $dateDe = $data->dateD ? new \DateTime($data->dateD) : null;
        $dateFi = $data->dateF ? new \DateTime($data->dateF) : null;

        if(isset($data->value) && TypeVariable::is_not_null($data->value) && $data->value){
       
            $dateDe =   $dateD;
            $dateFi =  $dateF;
        }
      
        $datas = [];
        $step = explode('-', $data->type);
       
        if($step[0] === 'DASH_OWNER'){
            if ($step[1] === 'Tout') {
                $datas = $this->ownerRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
            }elseif ($step[1] === 'Actif') {
                $datas = $this->ownerRepository->findRowBoard($dateDe, $dateFi, $agency, Mandate::ETAT['VALIDE'], $data);
            }elseif ($step[1] === 'Inactif') {
                $datasT = $this->ownerRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
                $datasT = array_filter($datasT, function($item) {
                    return $item->getEtat() != Contract::ETAT['ACTIF'];
                });
                $datas = array_merge(((new ArrayCollection($datasT)))->toArray(), []);
            }
            
        }elseif ($step[0] === 'DASH_TENANT') {
             if ($step[1] === 'Tout') {
                $datas = $this->tenantRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
            }elseif ($step[1] === 'Actif') {
                $datas = $this->tenantRepository->findRowBoard($dateDe, $dateFi, $agency, Contract::ETAT['ACTIF'], $data);
            }elseif ($step[1] === 'Inactif') {
                $datasT = $this->tenantRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
                $datasT = array_filter($datasT, function($item) {
                    return $item->getEtat() != Contract::ETAT['ACTIF'];
                });
                $datas = array_merge(((new ArrayCollection($datasT)))->toArray(),[]);
            }
        }elseif ($step[0] === 'DASH_CONTRACT') {
            if ($step[1] === 'Tout') {
               $datas = $this->contractRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
           }elseif ($step[1] === 'Actif') {
                $datas = $this->contractRepository->findRowBoard($dateDe, $dateFi, $agency, Contract::ETAT['ACTIF'], $data);
           }elseif ($step[1] === 'Inactif') {
                $datas = $this->contractRepository->findRowBoard($dateDe, $dateFi, $agency, Contract::ETAT['INACTIF'], $data);
           }elseif ($step[1] === 'Resilié') {
                $datas = $this->contractRepository->findRowBoard($dateDe, $dateFi, $agency, Contract::ETAT['RESILIE'], $data);
           }
        }elseif ($step[0] === 'DASH_MANDAT') {
            if ($step[1] === 'Tout') {
                $datas = $this->mandateRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
        
           }elseif ($step[1] === 'Valide') {
                $datas = $this->mandateRepository->findRowBoard($dateDe, $dateFi, $agency, Mandate::ETAT['VALIDE'], $data);
    
            }elseif ($step[1] === 'Invalide') {
                $datas = $this->mandateRepository->findRowBoard($dateDe, $dateFi, $agency, Mandate::ETAT['INVALIDE'], $data);    
            }elseif ($step[1] === 'Resilié') {
                $datas = $this->mandateRepository->findRowBoard($dateDe, $dateFi, $agency, Mandate::ETAT['RESILIE'], $data);
    
           }
        }elseif ($step[0] === 'DASH_CUSTOMER') {
            if ($step[1] === 'Tout') {
                $datas = $this->customerRepository->findRowBoard($dateDe, $dateFi, $agency, null);
            }elseif ($step[1] === 'Actif') {
                $datas = $this->customerRepository->findRowBoard($dateDe, $dateFi, $agency, FolderCustomer::ETAT['VALIDE']);

            }elseif ($step[1] === 'Inactif') {
                $datasT = $this->customerRepository->findRowBoard($dateDe, $dateFi, $agency, null);
                $datasT = array_filter($datasT, function($item) {
                    return $item->getEtat() != Contract::ETAT['ACTIF'];
                });
                $datas = array_merge(((new ArrayCollection($datasT)))->toArray(), []);

            }
        }elseif ($step[0] === 'DASH_LOCATIVE') {
            if ($step[1] === 'Tout') {
                $datas = $this->rentalRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
            }elseif ($step[1] === 'Disponible') {
                $datas = $this->rentalRepository->findRowBoard($dateDe, $dateFi, $agency, Rental::ETAT['DISPONIBLE'], $data);
            }elseif ($step[1] === 'Occupée') {
                $datas = $this->rentalRepository->findRowBoard($dateDe, $dateFi, $agency, Rental::ETAT['OCCUPE'], $data);
            }elseif ($step[1] === 'Reservée') {
                $datas = $this->rentalRepository->findRowBoard($dateDe, $dateFi, $agency, House::ETAT['RESERVE'], $data);
            }
        }elseif ($step[0] === 'DASH_TICKET') {
            if ($step[1] === 'Tout') {
                $datas = $this->ticketRepository->findRowBoard($dateDe, $dateFi, $agency);
            }
        }elseif ($step[0] === 'DASH_IMMOBILIER') {
            if ($step[1] === 'Tout') {
                $datas = $this->houseRepository->findRowBoard($dateDe, $dateFi, $agency, null, null, $data);
            }elseif ($step[1] === 'Disponible') {
                $datas =  $this->houseRepository->findRowBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['DISPONIBLE'], $data);
            }elseif ($step[1] === 'Vendus') {
                $datas = $this->houseRepository->findRowBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['VENDU'], $data);
            }elseif ($step[1] === 'Reserve') {
                $datas = $this->houseRepository->findRowBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['RESERVE'], $data);
            }elseif ($step[1] === 'Vente') {
                $datasD = $this->houseRepository->findRowBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['DISPONIBLE'], $data);
                $datasV = $this->houseRepository->findRowBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['VENDU'], $data);
                $datasR= $this->houseRepository->findRowBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['RESERVE'], $data);
                $datas = array_merge($datasD, $datasV,$datasR);
            }

        }elseif ($step[0] === 'DASH_INTERVENTION') {
            if ($step[1] === 'Tout') {
                $datas = $this->constructionRepository->findRowBoard($dateDe, $dateFi, $agency);
            }
        }elseif ($step[0] === 'DASH_FOURNISSEUR') {
            if ($step[1] === 'Tout') {
                $datas = $this->providerRepository->findRowBoard($dateDe, $dateFi, $agency);
            }
        }elseif ($step[0] === 'DASH_REPAYMENT') {
            if ($step[1] === 'Tout') {
               $datas = $this->repaymentRepository->findRowBoard($dateD, $dateF, $agency, null, $data);
            }
        }elseif ($step[0] === 'DASH_PAYMENT') {
            if ($step[1] === 'Tout') {
                $datas = $this->paymentRepository->findRowBoard($dateDe, $dateFi, "TOUT", $agency, $data); 
            }
        }elseif ($step[0] === 'DASH_FACTURE') {
            if ($step[1] === 'Tout') {
                $datas = $this->invoiceRepository->findTotalRowBoard($dateDe, $dateFi, "TOUT", null, $agency, $data);
            }elseif ($step[1] === 'Attente') {
                $datas = $this->invoiceRepository->findTotalRowBoard($dateDe, $dateFi, "TOUT", Invoice::ETAT['ATTENTE'], $agency, $data);
            }elseif ($step[1] === 'Impaye') {
                $datas = $this->invoiceRepository->findTotalRowBoard($dateDe, $dateFi, "TOUT", Invoice::ETAT['IMPAYE'], $agency, $data);
            }elseif ($step[1] === 'En cours') {
                $datas = $this->invoiceRepository->findTotalRowBoard($dateDe, $dateFi, "TOUT", Invoice::ETAT['EN COURS'], $agency, $data);
            }elseif ($step[1] === 'solde') {
                $datas = $this->invoiceRepository->findTotalRowBoard($dateDe, $dateFi, "TOUT", Invoice::ETAT['SOLDE'], $agency, $data);
            }
       }elseif  ($step[0] === 'DASH_PROMOTION') {
            if ($step[1] === 'Programme') {
                $datas = $this->promotionRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
            }elseif($step[1] === 'Montant'){
            $datas = $this->promotionRepository->findArrayBoard($dateDe, $dateFi, $agency, $data);
            }

      }elseif  ($step[0] === 'DASH_HOME') {
            if ($step[1] === 'Occupes') {
                $datas =   $this->homeRepository->findRowBoard($dateDe, $dateFi, $agency, null, 'VENDU', $data);
            }elseif ($step[1] === 'Reserve') {
                $datas =   $this->homeRepository->findRowBoard($dateDe, $dateFi, $agency, null, 'RESERVE', $data);
            }elseif ($step[1] === 'Disponible') {
                $datas =   $this->homeRepository->findRowBoard($dateDe, $dateFi, $agency, null, 'DISPONIBLE', $data);
            }

        }elseif  ($step[0] === 'DASH_LOT') {
            if ($step[1] === 'Occupes') {
                $datas =   $this->lotRepository->findRowBoard($dateDe, $dateFi, $agency, null, 'VENDU', $data);
            }elseif ($step[1] === 'Reserve') {
                $datas =   $this->lotRepository->findRowBoard($dateDe, $dateFi, $agency, null, 'RESERVE', $data);
            }elseif ($step[1] === 'Disponible') {
                $datas =   $this->lotRepository->findRowBoard($dateDe, $dateFi, $agency, null, 'DISPONIBLE', $data);
            }elseif ($step[1] === 'Tout') {
                $datas =  $this->subdivisionRepository->findRowBoard($dateDe, $dateFi, $agency, null, $data);
            }    
        }elseif  ($step[0] === 'DASH_PROSPECT') {
            $data->dateD = $data->dateD &&  $data->dateD != "null" ? new \DateTime($data->dateD) : (new \DateTime('first day of this month'));
            $data->dateF = $data->dateF &&  $data->dateF != "null" ? new \DateTime($data->dateF) : (new \DateTime('last day of this month'));

            if ($step[1] === 'Tout') {
                $datas =   $this->prospectRepository->findRowBord($agency, $data, null);
           
            }elseif ($step[1] === 'Achat') {
                $datas =   $this->prospectRepository->findRowBord($agency, $data, "ACHAT");
            }elseif ($step[1] === 'Location') {
                $datas =  $this->prospectRepository->findRowBord($agency, $data, "LOCATION");
            }    
        }elseif  ($step[0] === 'DASH_RESERVATION') {
            $data->dateD = $data->dateD &&  $data->dateD != "null" ? new \DateTime($data->dateD) : (new \DateTime('first day of this month'));
            $data->dateF = $data->dateF &&  $data->dateF != "null" ? new \DateTime($data->dateF) : (new \DateTime('last day of this month'));

            if ($step[1] === 'Tout') {
                
                $datas =   $this->reservationRepository->findRowBord($agency, $data, null);
           
            }elseif ($step[1] === 'Achat') {
                $datas =   $this->reservationRepository->findRowBord($agency, $data, "ACHAT");
            }elseif ($step[1] === 'Location') {
                $datas =  $this->reservationRepository->findRowBord($agency, $data, "LOCATION");
            }    
        }elseif  ($step[0] === 'DASH_INVOCEPRE') {
            $data->dateD = $data->dateD &&  $data->dateD != "null" ? new \DateTime($data->dateD) : (new \DateTime('first day of this month'));
            $data->dateF = $data->dateF &&  $data->dateF != "null" ? new \DateTime($data->dateF) : (new \DateTime('last day of this month'));

            if ($step[1] === 'Vente') {
                $datas =   $this->invoicePreRepository->findRowBord($agency, $data, "ACHAT", null);
            }elseif ($step[1] === 'Location') {
                $datas =  $this->invoicePreRepository->findRowBord($agency, $data, "LOCATION", null);
            }    
       }


        return $datas;
    }

    /**
     * Tableau pbord principal
     * @param object $data
     * @param Agency $agency
     */
    public function wallet(object $data, Agency $agency, $uuid){
        $datas = [];
        $wallet = null;
        
        if(
            $data->type === "AGENCY" || $data->type === "SOLDE_AGENCY" || $data->type === "COMMISSION_LOYER" || $data->type === "CAUTION_AGENCY" ||
            $data->type === "TVA_COMMISSION_AGENCY" || $data->type === "DEPENSE_AGENCY" || $data->type === "HONORAIRE_AGENCE_AGENCY" ||
            $data->type === "TIMBRES_FISCAUX_AGENCY" || $data->type === "TIMBRES_FISCAUX_AGENCY" || $data->type === "DROIT_ENREGISTREMENT_AGENCY" || 
            $data->type === "FRAIS_DOSSIER_AGENCY" || $data->type === "FRAIS_ASSURANCE_AGENCY" || $data->type === "AUTRE_AGENCY"  || $data->type === "CIE_SODECI_AGENCY" 
        ){
            $wallet = $agency->getWallet();
        }elseif ($data->type === "OWNER" || $data->type === "SOLDE_OWNER" || $data->type === "LOYER" || $data->type === "CAUTION_OWNER" ||$data->type === "COMMISSION_OWNER") {
            
            $owner = $this->ownerRepository->findOneByUuid($uuid);
            $wallet = $owner ? $owner->getWallet() : null;
        }
        if($data->type === "AGENCY"){
            $transactions = $this->optionWaRepository->findDashboard($agency, $wallet,  $data);
            $oldTransction = count($transactions) > 0 ? $transactions[count($transactions) -1] : null;
            $row = [];
            if(
                (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) ||
                (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) 
            )
            {
                $row["solde"] = $oldTransction ? $oldTransction->getSoldeNew() : 0;
                $row["caution"] = $oldTransction ? $oldTransction->getCaution() : 0;
                $row["commission"] = $oldTransction ? $oldTransction->getCommission() : 0;
                $row["cie"] = $oldTransction ? $oldTransction->getCieSodeci() : 0;
                $row["tva"] = $oldTransction ? $oldTransction->getImpotCommission() : 0;
                $row["droit"] = $oldTransction ? $oldTransction->getDroitEnregistrement() : 0;
                $row["honoraire"] = $oldTransction ? $oldTransction->getHonoraire() : 0;
                $row["depense"] = 0;
                $row["dossier"] = $oldTransction ? $oldTransction->getFraisDossierLocation() : 0;
                $row["assurance"] = $oldTransction ? $oldTransction->getFraisAssurance() : 0;
                $row["timbre"] = $oldTransction ? $oldTransction->getTimbre() : 0;
                $row["autre"] = $oldTransction ? $oldTransction->getAutre() : 0;
                $row["libelle"] = $oldTransction ? $oldTransction->getLibelle() : 0;
                $row["date"] = $oldTransction ? $oldTransction->getDate() : 0;
                $row["debit"] = $oldTransction ? $oldTransction->getDebit() : 0;
                $row["credit"] = $oldTransction ? $oldTransction->getCredit() : 0;
            }else{
                $row["solde"] = $wallet && $wallet->getSolde() ? $wallet->getSolde() : 0;
                $row["caution"] = $wallet && $wallet->getCaution() ? $wallet->getCaution() : 0;
                $row["commission"] = $wallet && $wallet->getCommission() ? $wallet->getCommission() : 0;
                $row["cie"] = $wallet && $wallet->getCieSodeci() ? $wallet->getCieSodeci() : 0;
                $row["tva"] = $wallet && $wallet->getImpotCommission() ? $wallet->getImpotCommission() : 0;
                $row["droit"] = $wallet && $wallet->getDroitEnregistrement() ? $wallet->getDroitEnregistrement() : 0;
                $row["honoraire"] = $wallet && $wallet->getHonoraire() ? $wallet->getHonoraire() : 0;
                $row["depense"] = 0;
                $row["dossier"] = $wallet && $wallet->getFraisDossierLocation() ? $wallet->getFraisDossierLocation() : 0 ;
                $row["assurance"] = $wallet && $wallet->getFraisAssurance() ? $wallet->getFraisAssurance() :0;
                $row["timbre"] = $wallet && $wallet->getTimbre() ? $wallet->getTimbre() : 0;
                $row["autre"] = $wallet && $wallet->getAutre() ? $wallet->getAutre() : 0;
            }
            $datas["widget"] = $row;
            $datas["listing"] = $transactions;

        
            $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
            $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
            $row = $this->dateRow2($dateD, $dateF);
            // DIAGRAMME 
            $graph = [
                'mois' => [],
                'solde' => [],
                'commission' => [],
                'caution' => [],
                'tva' => [],
                'depense' => [],
                'cie' => [],
                'honoraire' => [],
                'droit' => [],
                'fraisDossier' => [],
                'fraisAss' => [],
                'timbres' => []
            ];
            foreach ($row as $key => $item) {
                // Récupérer les comptages
                $debut = new \DateTime($item['dateD']) ?? null;
                $fin = new \DateTime($item['dateF']) ?? null;
                $solde = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, null);
                $commission = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "COMMISSION_LOYER");
                $caution = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "CAUTION");
                $tva = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "TVA_COMMISSION");
                $depense = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "DEPENSE");
                $cie = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $debut, "CIE_SODECI");
                $honoraire = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "HONORAIRE");
                $droit = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "DROITS_ENREGISTREMENT");
                $fraisDossier = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "FRAIS_DOSSIER");
                $fraisAss = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "FRAIS_ASSURANCE");
                $timbres = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "TIMBRE");
    
                // Ajouter les valeurs au tableau approprié
                $graph['solde'][] = $solde;
                $graph['commission'][] = $commission;
                $graph['caution'][] = $caution;
                $graph['tva'][] = $tva;
                $graph['depense'][] = $depense;
                $graph['cie'][] = $cie;
                $graph['honoraire'][] = $honoraire;
                $graph['droit'][] = $droit;
                $graph['fraisDossier'][] = $fraisDossier;
                $graph['fraisAss'][] = $fraisAss;
                $graph['timbres'][] = $timbres;
    
                // Ajouter le libellé du mois
                $graph['mois'][] = $item['libelle'];
            }
            $datas["graph"] = $graph;
        }
        if($data->type === "OWNER"){
            $transactions = $this->optionWaRepository->findDashboard($agency, $wallet,  $data);
            $oldTransction = count($transactions) > 0 ? $transactions[count($transactions) -1] : null;
            $row = [];
            if(
                (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) ||
                (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) 
            )
            {
                $row["solde"] = $oldTransction ? $oldTransction->getSoldeNew() : 0;
                $row["caution"] = $oldTransction ? $oldTransction->getCaution() : 0;
                $row["commission"] = $oldTransction ? $oldTransction->getCommission() : 0;
                $row["depense"] = 0;
                $row["loyer"] = $oldTransction ? $oldTransction->getLoyer() : 0;
                $row["date"] = $oldTransction ? $oldTransction->getDate() : 0;
                $row["debit"] = $oldTransction ? $oldTransction->getDebit() : 0;
                $row["credit"] = $oldTransction ? $oldTransction->getCredit() : 0;
            }else{
                $row["solde"] =  $wallet && $wallet->getSolde() ? $wallet->getSolde() : 0;
                $row["caution"] = $wallet ? $wallet->getCaution() : 0;
                $row["commission"] = $wallet ? $wallet->getCommission() : 0;
                $row["depense"] = $wallet ? $wallet->getSpent() : 0;
                $row["loyer"] = $wallet ? $wallet->getLoyer() : 0;
            }
            $datas["widget"] = $row;
            $datas["listing"] = $transactions;
        
            $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
            $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
            $row = $this->dateRow2($dateD, $dateF);
            // DIAGRAMME 
            $graph = [
                'mois' => [],
                'solde' => [],
                'commission' => [],
                'caution' => [],
                'loyer' => [],
            ];
            foreach ($row as $key => $item) {
                // Récupérer les comptages
                $debut = new \DateTime($item['dateD']) ?? null;
                $fin = new \DateTime($item['dateF']) ?? null;
                $solde = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, null);
                $commission = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "COMMISSION_LOYER");
                $caution = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "CAUTION");
                $loyer = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "LOYER");
                $depense = $this->optionWaRepository->findByBoard($agency, $wallet, $debut, $fin, "DEPENSE");
    
                // Ajouter les valeurs au tableau approprié
                $graph['solde'][] = $solde;
                $graph['commission'][] = $commission;
                $graph['caution'][] = $caution;
                $graph['loyer'][] = $loyer;
                $graph['depense'][] = $depense;
    
                // Ajouter le libellé du mois
                $graph['mois'][] = $item['libelle'];
            }
            $datas["graph"] = $graph;
        }

        if($data->type === "SOLDE_AGENCY" || $data->type === 'SOLDE_OWNER'){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, null);
            $datas= $optionW;
        }elseif($data->type === "COMMISSION_LOYER" || $data->type === "COMMISSION_OWNER"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'COMMISSION_LOYER');
            $datas = $optionW;
        }elseif($data->type === "CAUTION_AGENCY" || $data->type === "CAUTION_OWNER"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'CAUTION');
            $datas= $optionW;
        }elseif($data->type === "DEPENSE_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'DEPENSE');
            $datas = $optionW;
        }elseif($data->type === "HONORAIRE_AGENCE_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'HONORAIRE');
            $datas = $optionW;
        }elseif($data->type === "TVA_COMMISSION_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'TVA_COMMISSION');
            $datas = $optionW;
        }elseif($data->type === "TIMBRES_FISCAUX_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'CIE_SODECI');
            $datas = $optionW;
        }elseif($data->type === "DROIT_ENREGISTREMENT_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'DROITS_ENREGISTREMENT');
            $datas = $optionW;
        }elseif($data->type === "FRAIS_DOSSIER_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'FRAIS_DOSSIER');
            $datas = $optionW;
        }elseif($data->type === "FRAIS_ASSURANCE_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'FRAIS_ASSURANCE');
            $datas = $optionW;
        }elseif($data->type === "AUTRE_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'AUTRE');
            $datas = $optionW;
        }elseif($data->type === "CIE_SODECI_AGENCY"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'CIE_SODECI');
            $datas = $optionW;
        }elseif($data->type === "LOYER"){
            $optionW = $this->optionWaRepository->findByListing($agency, $wallet, $data, 'LOYER');
            $datas = $optionW;
        }
        return $datas;
    }

    /**
     * Tableau pbord principal
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function validation(object $data, Agency $agency, $uuid){
        $user = $this->userRepository->findOneByUuid($uuid);
        $datas = [];
        if($user){
            $pay = $this->paymentRepository->findValidation($agency, $user, $data);
            $payCl = $this->paymentCustomerRepository->findValidation($agency, $user, $data);
            $cont = $this->contractRepository->findValidation($agency, $user, $data);
            $fol = $this->folderRepository->findValidation($agency, $user, $data);
            $mandat = $this->mandateRepository->findValidation($agency, $user, $data);
            $repay = $this->repaymentRepository->findValidation($agency, $user, $data);
            $inv = $this->inventoryRepository->findValidation($agency, $user, $data);
            $resili = $this->terminateRepository->findValidation($agency, $user, $data);
            $renew = $this->renewRepository->findValidation($agency, $user, $data);
            $resiliF = $this->folderTerminateRepository->findValidation($agency, $user, $data);
            $spents = $this->spentRepository->findValidation($agency, $user, $data);
            $supplies = $this->supplyRepository->findValidation($agency, $user, $data);
            $funds = $this->fundRequestRepository->findValidation($agency, $user, $data);

            $datas['pay'] = count($pay);
            $datas['payCl'] = count($payCl);
            $datas['cont'] = count($cont);
            $datas['fol'] = count($fol);
            $datas['mandat'] = count($mandat);
            $datas['repay'] = count($repay);
            $datas['inv'] = count($inv);
            $datas['resili'] = count($resili);
            $datas['resiliF'] =count($resiliF); 0;
            $datas['renew'] = count($renew);
            $datas['spents'] = count($spents);
            $datas['supplies'] = count($supplies);
            $datas['mutation'] = 0;
            $datas['funds'] = count($funds);
        }
        return $datas;
    }
           
    /**
     * Tabeleau pbord principal
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function default(object $data, Agency $agency){
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];

        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        $mois = $this->dateRow($dateD, $dateF);

        $dateDe = $data->dateD ? new \DateTime($data->dateD) : null;
        $dateFi = $data->dateF ? new \DateTime($data->dateF) : null;

        $facture = [
            'paye' => [],
            'total' => [],
            'impaye' => []
        ];
        foreach ($mois as $tab) {
            $tmpC['nbr'] = $this->contractRepository->findCountBoard(new \DateTime($tab['dateD']), new \DateTime($tab['dateF']), $agency, null, null);
            $tmpM['nbr'] = $this->mandateRepository->findCountBoard($tab['dateD'], $tab['dateF'], $agency, null, null);
            $total = $this->invoiceRepository->findTotalBoardDefault($tab['dateD'], $tab['dateF'], $agency, 'LOYER', null);
            $paye = $this->invoiceRepository->findTotalBoardDefault($tab['dateD'], $tab['dateF'], $agency, 'LOYER', Payment::ETAT['VALIDE']);
            $impaye = $total - $paye;
            $datas['mandat'][] = $tmpM;
            $datas['contrat'][] = $tmpC;


            $facture['total'][] = $total;
            $facture['paye'][] = $paye;
            $facture['impaye'][] = $impaye;
            $facture['mois'][] = $tab['libelle'];
        }
        $datas["facture"] = $facture;

        $datas['widget']['proprietaire']['tout'] = $this->ownerRepository->findCountBoard($dateDe, $dateFi, $agency, null, $data);
        $datas['widget']['proprietaire']['actif'] = $this->ownerRepository->findCountBoard($dateDe, $dateFi, $agency, Mandate::ETAT['VALIDE'], $data);
        $datas['widget']['proprietaire']['inactif'] =  $datas['widget']['proprietaire']['tout'] - $datas['widget']['proprietaire']['actif'];

        $datas['widget']['locataire']['tout'] = $this->tenantRepository->findCountBoard($dateDe, $dateFi, $agency, null, $data);
        $datas['widget']['locataire']['actif'] = $this->tenantRepository->findCountBoard($dateDe, $dateFi, $agency, Contract::ETAT['ACTIF'], $data);
        $datas['widget']['locataire']['inactif'] =  $datas['widget']['locataire']['tout'] - $datas['widget']['locataire']['actif'];

        $datas['widget']['client']['tout'] = $this->customerRepository->findCountBoard($dateDe, $dateFi, $agency, null);
        $datas['widget']['client']['actif'] = $this->customerRepository->findCountBoard($dateDe, $dateFi, $agency, FolderCustomer::ETAT['VALIDE']);
        $datas['widget']['client']['inactif'] = $datas['widget']['client']['tout'] - $datas['widget']['client']['actif'];

        $datas['widget']['locative']['tout'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, $agency, null, null);
        $datas['widget']['locative']['dispo'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, $agency, Rental::ETAT['DISPONIBLE'], null);
        $datas['widget']['locative']['occup'] = $this->rentalRepository->findCountBoard($dateDe, $dateFi, $agency, Rental::ETAT['OCCUPE'], null);

        $datas['widget']['contrat']['tout'] = $this->contractRepository->findCountBoard($dateDe, $dateFi, $agency, null, null);
        $datas['widget']['contrat']['actif'] = $this->contractRepository->findCountBoard($dateDe, $dateFi, $agency, Contract::ETAT['ACTIF'], null);
        $datas['widget']['contrat']['inactif'] = $this->contractRepository->findCountBoard($dateDe, $dateFi, $agency, Contract::ETAT['INACTIF'], null);
        $datas['widget']['contrat']['resilie'] = $this->contractRepository->findCountBoard($dateDe, $dateFi, $agency, Contract::ETAT['RESILIE'], null);

        $datas['widget']['mandat']['tout'] = $this->mandateRepository->findCountBoard($dateDe, $dateFi, $agency, null, null);
        $datas['widget']['mandat']['valide'] = $this->mandateRepository->findCountBoard($dateDe, $dateFi, $agency, Mandate::ETAT['VALIDE'], null);
        $datas['widget']['mandat']['invalide'] = $this->mandateRepository->findCountBoard($dateDe, $dateFi, $agency, Mandate::ETAT['INVALIDE'], null);
        $datas['widget']['mandat']['resilie'] = $this->mandateRepository->findCountBoard($dateDe, $dateFi, $agency, Mandate::ETAT['RESILIE'], null);

        $datas['widget']['bien'] = $this->houseRepository->findCountBoard($dateDe, $dateFi, $agency, null, null, null);
        $datas['widget']['chantier'] = $this->constructionRepository->findCountBoard($dateDe, $dateFi, $agency);
        $datas['widget']['ticket'] = $this->ticketRepository->findCountBoard($dateDe, $dateFi, $agency);
        $datas['widget']['fournisseur'] = $this->providerRepository->findCountBoard($dateDe, $dateFi, $agency);

        
        // LISTE DES 10 DERNIERS LOCATAIRES ACTIF
        $tenantList = $this->tenantRepository->findArrayBoard($dateDe, $dateFi, $agency);
        $datas['listing']['tenant'] = $tenantList;
        // LISTE DES 10 DERNIERS PROPRIETAIRES ACTIF
        $ownerList = $this->ownerRepository->findArrayBoard($dateDe, $dateFi, $agency, Mandate::ETAT['VALIDE']);
        $datas['listing']['owner'] = $ownerList;
        // LISTE DES 10 DERNIERS LOYER SOLDE
        $rentS = $this->rentRepository->findArrayBoard($dateDe, $dateFi, $agency, Invoice::ETAT['SOLDE']);
        $datas['listing']['rentS'] = $rentS;
        // LISTE DES 10 DERNIERS LOYER EN ATTENTE DE PAIEMENT
        $rentA = $this->rentRepository->findArrayBoard($dateDe, $dateFi, $agency, Invoice::ETAT['ATTENTE']);
        $datas['listing']['rentA'] = $rentA;
        return $datas;
    }

    /**
     * Requete du tableau de bord proprietaire
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function owner(object $data, Agency $agency){
        $data->type = $data->type === 'TOUT' ? $data->type : 'TOUT';
        $this->chechRequirements($data, $agency); 
        $datas = [];

        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));

        $nbrD = 0;
        $nbrR = 0;
        $nbrO = 0;
        $rentals = $this->rentalRepository->findBoard($dateD, $dateF, $agency, $data);
        foreach ($rentals as $rental) {
            $nbrD += ($rental->getEtat() === Rental::ETAT['DISPONIBLE']) ? 1 : 0;
            $nbrR += ($rental->getEtat() === Rental::ETAT['RESERVE']) ? 1 : 0;
            $nbrO += ($rental->getEtat() === Rental::ETAT['OCCUPE']) ? 1 : 0;
        }
        //DIAGRAMME CIRCULAIRE DES LOCATIVES EN FONCTION DE LA DISPONIBILITE
        $total = $nbrD + $nbrR + $nbrO;
        $prcD = $nbrD === 0 ? 0 : ($nbrD * 100)/$total;
        $prcR = $nbrR === 0 ? 0 : ($nbrR * 100)/$total;
        $prcO = $nbrO === 0 ? 0 : ($nbrO * 100)/$total;
        $datas['pie'] = [$prcO, $prcR, $prcD];

        // RESULTAT WIDGET DES NOMBRES
        $datas['widget']['nbrP'] = $this->ownerRepository->findCountBoard($dateD, $dateF, $agency, null, $data);
        $datas['widget']['nbrL'] = $this->rentalRepository->findCountBoard($dateD, $dateF, $agency, null, $data);
        $datas['widget']['nbrM'] =  $this->mandateRepository->findCountBoard($dateD, $dateF, $agency, null, $data);
        $datas['widget']['nbrH'] = $this->houseRepository->findCountBoard($dateD, $dateF, $agency, null, null, $data);
        $datas['widget']['nbrR'] = $this->repaymentRepository->findCountBoard($dateD, $dateF, $agency, null, $data);
        // RESULTAT WIDGET DES NOMBRES
        $datas['widget']['bien']['venteO'] = $this->houseRepository->findCountBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['VENDU'], $data);
        $datas['widget']['bien']['venteR'] = $this->houseRepository->findCountBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['RESERVE'], $data);
        $datas['widget']['bien']['venteD'] =  $this->houseRepository->findCountBoard($dateD, $dateF, $agency, House::DISPONIBLE['VENTE'], House::ETAT['DISPONIBLE'], $data);
        $datas['widget']['bien']['vente'] =  $datas['widget']['bien']['venteD'] + $datas['widget']['bien']['venteR'] + $datas['widget']['bien']['venteO'];

        $datas['widget']['bien']['locaO'] = $this->rentalRepository->findCountBoard($dateD, $dateF, $agency, Rental::ETAT['OCCUPE'], $data);
        $datas['widget']['bien']['locaR'] = $this->rentalRepository->findCountBoard($dateD, $dateF, $agency, House::ETAT['RESERVE'], $data);
        $datas['widget']['bien']['locaD'] =  $this->rentalRepository->findCountBoard($dateD, $dateF, $agency, House::ETAT['DISPONIBLE'], $data);
        $datas['widget']['bien']['loca'] =  $datas['widget']['bien']['locaO'] + $datas['widget']['bien']['locaR'] + $datas['widget']['bien']['locaD'];

        // LISTE DES 10 DERNIERS MANDATS VALIDE
        $mandateV = $this->mandateRepository->findByEtat($agency, Mandate::ETAT['VALIDE'], $data);
        $datas['listing']['mandateV'] = $mandateV;
        // LISTE DES 10 DERNIERS LOCATAIRES ACTIF
        $ownerA = $this->ownerRepository->findArrayBoard($dateD, $dateF, $agency, Mandate::ETAT['VALIDE'], $data);
        $datas['listing']['ownerA'] = $ownerA;
    
        return $datas;
    }

    /**
     * Tableau de bord loataire
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function tenant(object $data, Agency $agency){
        $this->chechRequirements($data, $agency);
        $datas = [];
        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        $mois = $this->dateRow($dateD, $dateF);

        $dateDe = $data->dateD ? new \DateTime($data->dateD) : null;
        $dateFi = $data->dateF ? new \DateTime($data->dateF) : null;

        $nbrA = 0;
        $nbrE = 0;
        $nbrI = 0;
        $nbrS = 0;

        $facture = [
            'paye' => [],
            'total' => [],
            'impaye' => []
        ];
        foreach ($mois as $tab) {
            $results = [];
            $totalM = 0;
            $impayeM = 0;
            $payeM = 0;
            $results = $this->invoiceRepository->findBoard(new \DateTime($tab['dateD']), new \DateTime($tab['dateF']), $data->type, $agency, $data);
            foreach ($results as $result) {
                $totalM += $result->getMontant();
                $impayeM += $result->getImpaye();
                $payeM += $result->getPaye();
                $nbrA += ($result->getEtat() === Invoice::ETAT['ATTENTE']) ? 1 : 0;
                $nbrE += ($result->getEtat() === Invoice::ETAT['EN COURS']) ? 1 : 0;
                $nbrI += ($result->getEtat() === Invoice::ETAT['IMPAYE']) ? 1 : 0;
                $nbrS += ($result->getEtat() === Invoice::ETAT['SOLDE']) ? 1 : 0;
            }
            $facture['total'][] = $totalM;
            $facture['paye'][] = $payeM;
            $facture['impaye'][] = $impayeM;
            $facture['mois'][] = $tab['libelle'];
        }
        $datas["facture"] = $facture;

        //DIAGRAMME CIRCULAIRE DES DIFFERENTS ETAT DE LA FACTURE
        $total = $nbrA + $nbrE + $nbrI + $nbrS;
        $prcA = $nbrA > 0 ? ($nbrA * 100) / $total : 0;
        $prcE = $nbrE > 0 ? ($nbrE * 100) / $total : 0;
        $prcI  = $nbrI > 0 ? ($nbrI * 100) / $total : 0;
        $prcS = $nbrS > 0 ? ($nbrS * 100) / $total : 0;
        $datas['pie'] = [$prcA, $prcI, $prcE, $prcS];

      
        // RESULTAT WIDGET DES NOMBRES
        $datas['widget']['info']['nbrF'] = $this->invoiceRepository->findCountBoard($dateDe, $dateFi, $data->type, null, $agency, $data);
        $datas['widget']['info']['nbrL'] = $this->tenantRepository->findCountBoard($dateDe, $dateFi, $agency, null, $data);
        $datas['widget']['info']['nbrC'] =  $this->contractRepository->findCountBoard($dateDe, $dateFi, $agency, null, $data);
        $datas['widget']['info']['nbrP'] = $this->paymentRepository->findCountBoard($dateDe, $dateFi, $data->type, $agency, $data); 
        // RESULTAT WIDGET DES NOMBRES ET DES TOTAUX CONCERNANT LES TYPES FACTURES
        $datas['widget']['invoice']['total']['nbrT'] = $this->invoiceRepository->findCountBoard($dateDe, $dateFi, $data->type, null, $agency, $data);
        $datas['widget']['invoice']['cours']['nbrE'] = $this->invoiceRepository->findCountBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['EN COURS'], $agency, $data);
        $datas['widget']['invoice']['attente']['nbrA'] = $this->invoiceRepository->findCountBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['ATTENTE'], $agency, $data);
        $datas['widget']['invoice']['impaye']['nbrI'] = $this->invoiceRepository->findCountBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['IMPAYE'], $agency, $data);
        $datas['widget']['invoice']['solde']['nbrS'] = $this->invoiceRepository->findCountBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['SOLDE'], $agency, $data);

        $datas['widget']['invoice']['total']['mtnT'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, $data->type, null, $agency, $data);
        $datas['widget']['invoice']['cours']['mtnE'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['EN COURS'], $agency, $data);
        $datas['widget']['invoice']['attente']['mtnA'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['ATTENTE'], $agency, $data);
        $datas['widget']['invoice']['impaye']['mtnI'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['IMPAYE'], $agency, $data);
        $datas['widget']['invoice']['solde']['mtnS'] = $this->invoiceRepository->findTotalBoard($dateDe, $dateFi, $data->type, Invoice::ETAT['SOLDE'], $agency, $data);


        // LISTE DES LOCATAIRES AYANT AU MOINS UN IMPAYE
        $tenantI = $this->tenantRepository->findBoard(null, null, $agency, true, $data);
        $datas['tenantI'] = $tenantI;
        // LISTE DES 10 DERNIERS CONTRAT ACTIF
        $contractA = $this->contractRepository->findByEtat($agency, Contract::ETAT['ACTIF'], $data);
        $datas['contractA'] = $contractA;
        // LISTE DES 10 DERNIERS CONTRAT RESILIE
        $contractR = $this->contractRepository->findByEtat($agency, Contract::ETAT['RESILIE'], $data);
        $datas['contractR'] = $contractR;
        // LISTE DES 10 CONTRAT A RENOUVELLER 
        $contractRe = $this->contractRepository->findByEtat($agency, Contract::ETAT['ACTIF'], $data);
        $datas['contractRe'] = $contractRe;

        return $datas;
    }

    /**
     * Tableau de bord promotion immobiliere
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function promotion(object $data, Agency $agency){
        $this->chechRequirements($data, $agency);
        $datas = [];
        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        $mois = $this->dateRow($dateD, $dateF);

        $dateDe = $data->dateD ? new \DateTime($data->dateD) : null;
        $dateFi = $data->dateF ? new \DateTime($data->dateF) : null;
                

        $facture = [
            'total' => [],
            'paye' => [],
            'impaye' => []
        ];
        $echeances = [
            'total' => [],
            'paye' => [],
            'impaye' => []
        ];
        foreach ($mois as $tab) {
            $results = [];
            $resultsEch = [];
            $resultsPay = [];
            $totalM = 0;
            $prevision = 0;
            $regle = 0;
            $impayeM = 0;
            $payeM = 0;
            $results = $this->invoiceFolderRepository->findBoard($tab["dateD"], $tab["dateF"], $agency, true, $data->name, FolderCustomer::MOTIF['MAISON'], $data);
            $resultsEch = $this->echeancierFolderRepository->findBoard($tab["dateD"], $tab["dateF"], $agency, true, $data->name, FolderCustomer::MOTIF['MAISON'], $data);
            foreach ($results as $result) {
                $totalM += $result->getMontant();
                $impayeM += $result->getImpaye();
                $payeM += $result->getPaye();
            }
            foreach ($resultsEch as $ech) { $prevision += $ech->getMontant(); }

            if($prevision > 0){
                $resultsPay = $this->paymentCustomerRepository->findBoard($tab["dateD"], $tab["dateF"], $agency, true, $data->name, FolderCustomer::MOTIF['MAISON'], $data);
                foreach ($resultsPay as $pay) {
                    $regle += $pay->getMontant();
                }
            }

            $echeances['total'][] = $prevision;
            $echeances['paye'][] = $regle;
            $echeances['impaye'][] = $prevision - $regle;
            $echeances['mois'][] = $tab['libelle'];
            $datas['echeanciers'][] = $echeances;

            $facture['total'][] = $totalM;
            $facture['paye'][] = $payeM;
            $facture['impaye'][] = $impayeM;
            $facture['mois'][] = $tab['libelle'];
        }            
        $datas['facture'] = $facture;
        $datas['echeances'] = $echeances;

        // RESULTAT WIDGET DES NOMBRES
        $nbrV =  $this->homeRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', 'VENDU', $data);
        $nbrR = $this->homeRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', 'RESERVE', $data);
        $nbrD = $this->homeRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', 'DISPONIBLE', $data);

        $datas['widget']['promotion']['nbr'] = $this->promotionRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', $data);
        // $datas['widget']['promotion']['mtn'] = $this->promotionRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM');
        $datas['widget']['promotion']['mtn'] = 0;
        $datas['widget']['houseV']['nbr'] = $nbrV;
        $datas['widget']['houseV']['mtn'] = $this->homeRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', 'VENDU', $data);
        $datas['widget']['houseR']['nbr'] =  $nbrR;
        $datas['widget']['houseR']['mtn'] =  $this->homeRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', 'RESERVE', $data);
        $datas['widget']['houseD']['nbr'] = $nbrD;     
        $datas['widget']['houseD']['mtn'] = $this->homeRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', 'DISPONIBLE', $data);
        
        $promotions = $this->promotionRepository->findArrayBoard($dateDe, $dateFi, $agency, $data);
        $mtnCa = 0;
        $mtnMa = 0;
        $mtnCc = 0;
        $mtnCr = 0;
        foreach ($promotions as $promotion) {
            $mtnCa += $promotion->getMontantCa();
            $mtnMa += $promotion->getMontantMarge();
            $mtnCc += $promotion->getMontantCc();
            $mtnCr += $promotion->getMontantCr();
        }
        $datas['widget']['montantCa'] = $mtnCa;
        $datas['widget']['montantMa'] = $mtnMa;
        $datas['widget']['montantCc'] = $mtnCc;
        $datas['widget']['montantCr'] = $mtnCr;

        //DIAGRAMME CIRCULAIRE DES DIFFERENTS ETAT DE LA FACTURE
        $total = $nbrV + $nbrR + $nbrD;
        $prcD = $nbrD > 0 ? ($nbrD * 100) / $total : 0;
        $prcV = $nbrV > 0 ? ($nbrV * 100) / $total : 0;
        $prcR = $nbrR > 0 ? ($nbrR * 100) / $total : 0;
        $datas['pie'] = [$prcV, $prcR, $prcD];
        return $datas;
    }

    /**
     * Tableau de bord lotissement
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function lotissement(object $data, Agency $agency){
        $this->chechRequirements($data, $agency);
        $datas = [];
        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        $mois = $this->dateRow($dateD, $dateF);

        $dateDe = $data->dateD ? new \DateTime($data->dateD) : null;
        $dateFi = $data->dateF ? new \DateTime($data->dateF) : null;
                

        $facture = [
            'total' => [],
            'paye' => [],
            'impaye' => []
        ];
        $echeances = [
            'total' => [],
            'paye' => [],
            'impaye' => []
        ];        foreach ($mois as $tab) {
            $results = [];
            $resultsEch = [];
            $resultsPay = [];
            $totalM = 0;
            $prc = 0;
            $prevision = 0;
            $regle = 0;
            $impayeM = 0;
            $payeM = 0;
            $results = $this->invoiceFolderRepository->findBoard($tab["dateD"], $tab["dateF"], $agency, true, $data->name, FolderCustomer::MOTIF['LOT'], $data);
            $resultsEch = $this->echeancierFolderRepository->findBoard($tab["dateD"], $tab["dateF"], $agency, true, $data->name, FolderCustomer::MOTIF['LOT'], $data);
            foreach ($results as $result) {
                $totalM += $result->getMontant();
                $impayeM += $result->getImpaye();
                $payeM += $result->getPaye();
            }
            foreach ($resultsEch as $ech) { $prevision += $ech->getMontant(); }
            if($prevision > 0){
                $resultsPay = $this->paymentCustomerRepository->findBoard($tab["dateD"], $tab["dateF"], $agency, true, $data->name, FolderCustomer::MOTIF['LOT'], $data);
                foreach ($resultsPay as $pay) {
                    $regle += $pay->getMontant();
                }
            }

            $echeances['total'][] = $prevision;
            $echeances['paye'][] = $regle;
            $echeances['impaye'][] = $prevision - $regle;
            $echeances['mois'][] = $tab['libelle'];
            $datas['echeanciers'][] = $echeances;

            $facture['total'][] = $totalM;
            $facture['paye'][] = $payeM;
            $facture['impaye'][] = $impayeM;
            $facture['mois'][] = $tab['libelle'];
        }            
        $datas['facture'] = $facture;
        $datas['echeances'] = $echeances;
         

        // RESULTAT WIDGET DES NOMBRES
        $nbrV =  $this->lotRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', 'VENDU', $data);
        $nbrR = $this->lotRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', 'RESERVE', $data);
        $nbrD = $this->lotRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', 'DISPONIBLE', $data);

        $datas['widget']['lotissement']['nbr'] = $this->subdivisionRepository->findCountBoard($dateDe, $dateFi, $agency, 'COUNT', $data);
        $datas['widget']['lotissement']['mtn'] = $this->subdivisionRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', $data);
        $datas['widget']['lotV']['nbr'] = $nbrV;
        $datas['widget']['lotV']['mtn'] = $this->lotRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', 'VENDU', $data);
        $datas['widget']['lotR']['nbr'] =  $nbrR;
        $datas['widget']['lotR']['mtn'] =  $this->lotRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', 'RESERVE', $data);
        $datas['widget']['lotD']['nbr'] = $nbrD;     
        $datas['widget']['lotD']['mtn'] = $this->lotRepository->findCountBoard($dateDe, $dateFi, $agency, 'SUM', 'DISPONIBLE', $data);

        //DIAGRAMME CIRCULAIRE DES DIFFERENTS ETAT DE LA FACTURE
        $total = $nbrV + $nbrR + $nbrD;
        $prcD = $nbrD > 0 ? ($nbrD * 100) / $total : 0;
        $prcV = $nbrV > 0 ? ($nbrV * 100) / $total : 0;
        $prcR = $nbrR > 0 ? ($nbrR * 100) / $total : 0;
        $datas['pie'] = [$prcV, $prcR, $prcD];

        return $datas;
    }

    /**
     * Tableau de bors tresorerie
     * @param object $data
     * @param Agency $agency
     * @param string|null $treasuryUuid
     * @return array
     */
    public function treasury(object $data, Agency $agency, ?string $treasuryUuid) {
        $this->chechRequirements($data, $agency);

        $datas = [];
        $datas = [];
        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-m-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        
        // INFORMATION SUR LA TRESORERIE
        $treasury = $this->treasuryRepository->findOneByUuid($treasuryUuid);
        $datas['treasury'] = $treasury;
                
        $mois = $this->month($dateD, $dateF);
        foreach ($mois as $list) {
            $tab = explode(",", $list);
            $tmp = [];
            $tmp['dem'] = $this->fundRequestRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['dep'] = $this->spentRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['rever'] = $this->paymentRepaymentRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['pay'] = $this->paymentRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['payC'] = $this->paymentCustomerRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['payF'] = $this->paymentFundingRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['supp'] = $this->supplyRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), $treasury, $agency, 'SUM');
            $tmp['date'] = DateHelper::MONTH_UPP_FR[(new \DateTime($tab[0]))->format("F")];
            $datas['graph'][] = $tmp;
        }

        //DIAGRAMME CIRCULAIRE DES DIFFERENTS ETAT DE LA FACTURE
        $fund = $this->fundRequestRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');
        $spent = $this->spentRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');
        $rever = $this->paymentRepaymentRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');
        $pay = $this->paymentRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');
        $payCust = $this->paymentCustomerRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');
        $payFun = $this->paymentFundingRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');
        $supply = $this->supplyRepository->findBoardTreasury($dateD, $dateF, $treasury, $agency, 'COUNT');

        $total = $fund + $spent + $rever + $pay + $payCust + $payFun + $supply;

        $datas['pie']['nbrDem'] = $total > 0 ? ($fund * 100)/$total : 0;
        $datas['pie']['nbrDep'] = $total > 0 ? ($spent * 100)/$total : 0;
        $datas['pie']['nbrR'] = $total > 0 ? ($rever * 100)/$total : 0;
        $datas['pie']['nbrP'] = $total > 0 ? ($pay * 100)/$total : 0;
        $datas['pie']['nbrPc'] = $total > 0 ? ($payCust * 100)/$total : 0;
        $datas['pie']['nbrPf'] = $total > 0 ? ($payFun * 100)/$total : 0;
        $datas['pie']['nbrA'] = $total > 0 ? ($supply * 100)/$total : 0;
  
        $day = $this->dayRepository->findOneBy(['treasury' => $treasury, 'etat' => Day::ETAT['ACTIF']]);        
        if ($day) {
            $mtnPayLocDeb = $this->paymentRepository->findBySum($day, $agency, Payment::COMPTE['DEBIT']);
            $mtnPayLocCre = $this->paymentRepository->findBySum($day, $agency, Payment::COMPTE['CREDIT']);
            $mtnRever = $this->paymentRepaymentRepository->findBySum($day, $agency, Payment::COMPTE['DEBIT']);
            $mtnPayCliCre = $this->paymentCustomerRepository->findBySum($day, $agency, PaymentCustomer::COMPTE['CREDIT']);
            $mtnPayCliDeb = $this->paymentCustomerRepository->findBySum($day, $agency, PaymentCustomer::COMPTE['DEBIT']);
            $mtnPF = $this->paymentFundingRepository->findBySum($day, $agency);
            $mtnSuppEnt = $this->supplyRepository->findBySum($day, $agency, $day->getTreasury(), 'ENTREE');
            $mtnSuppSort = $this->supplyRepository->findBySum($day, $agency, $day->getTreasury(), 'SORTIE');
            $mtnDemd = $this->fundRequestRepository->findBySum($day, $agency);
            $mtnDep = $this->spentRepository->findBySum($day, $agency);
            $mtnDepos = $this->depositRepository->findBySum($day->getTreasury(), $agency);
            $mtnWith = $this->withdrawRepository->findBySum($day->getTreasury(), $agency);
            $entree = ($day ? $day->getSoldeI() : 0) + $mtnPayLocCre + $mtnPayCliCre + $mtnSuppEnt + $mtnDepos;
            $sortie = $mtnDemd + $mtnDep + $mtnPF + $mtnPayLocDeb + $mtnPayCliDeb + $mtnSuppSort + $mtnRever + $mtnWith;
            $datas['widget']['entree'] = $day ? $entree : 0;
            $datas['widget']['sortie'] = $day ? $sortie : 0;
            // $datas['widget']['solde'] = $datas['widget']['entree'] - $datas['widget']['sortie'];
            $datas['widget']['solde'] = $treasury->getSolde();
        }
        return $datas;
    }

    /**
     * Tableau de bord loataire
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function crm($data, Agency $agency){
        
        $this->chechRequirements($data, $agency);
        $data->dateD = $data->dateD &&  $data->dateD != "null" ? new \DateTime($data->dateD) : (new \DateTime('first day of this month'));
        $data->dateF = $data->dateF &&  $data->dateF != "null" ? new \DateTime($data->dateF) : (new \DateTime('last day of this month'));

        $row = $this->dateRow2($data->dateD, $data->dateF);
        $datas = [];
        // Les widget de prospect de type vente et location
        $nbPr = $this->prospectRepository->findCountBord($agency, $data, null);
        $nbPrAc = $this->prospectRepository->findCountBord($agency, $data, "ACHAT");
        $nbPrLo = $this->prospectRepository->findCountBord($agency, $data, "LOCATION");
        $datas['widget']['nbPr'] = $nbPr;
        $datas['widget']['nbPrAc'] = $nbPrAc;
        $datas['widget']['nbPrLo'] = $nbPrLo;

        // Les widget de pre-reservation de nombre et montant
        $nbRe = $this->reservationRepository->findCountBord($agency, $data, null);
        $nbReAc = $this->reservationRepository->findCountBord($agency, $data, "ACHAT");
        $nbReLo = $this->reservationRepository->findCountBord($agency, $data, "LOCATION");
        
        $datas['widget']['nbRe'] = $nbRe;
        $datas['widget']['nbReAc'] = $nbReAc;
        $datas['widget']['nbReLo'] = $nbReLo;

        // Les widget de frais de reservation vente 
        $nbInPrVen = $this->invoicePreRepository->findCountBord($agency, $data, null, "COUNT");
        $mtnInPrVen = $this->invoicePreRepository->findCountBord($agency, $data, "ACHAT", "SUM");
        $datas['widget']['nbInPrVen'] = $nbInPrVen;
        $datas['widget']['mtnInPrVen'] = $mtnInPrVen;

        // Les widget de frais de reservation location 
        $nbInPrLoc = $this->invoicePreRepository->findCountBord($agency, $data, null, "COUNT");
        $mtnInPrLoc = $this->invoicePreRepository->findCountBord($agency, $data, "LOCATION", "SUM");
        $datas['widget']['nbInPrLoc'] = $nbInPrLoc;
        $datas['widget']['mtnInPrLoc'] = $mtnInPrLoc;
        
        // DIAGRAMME DES ACTIONS COMMERCIALES
        $graph1 = [
            'mois' => [],
            'contacts' => [],
            'bureau' => [],
            'chantier' => [],
            'contrats' => [],
            'annulations' => []
        ];
        foreach ($row as $key => $item) {
            // Récupérer les comptages
            $dateD = new \DateTime($item['dateD']) ?? null;
            $dateF = new \DateTime($item['dateF']) ?? null;
            $contactsCount = $this->actionRepository->findCountBord($agency, $data, "APPEL TELEPHONIQUE", null, null, null, $dateD, $dateF);
            $bureauCount = $this->actionRepository->findCountBord($agency, $data, "VISITE BUREAU", null, null, null, $dateD, $dateF);
            $chantierCount = $this->actionRepository->findCountBord($agency, $data, "VISITE CHANTIER", null, null, null, $dateD, $dateF);
            $contratsCount = $this->actionRepository->findCountBord($agency, $data, "CONTRACTS ENVOYES", null, null, null, $dateD, $dateF);
            $annulationsCount = $this->actionRepository->findCountBord($agency, $data, "ANNULATIONS", null, null, null, $dateD, $dateF);

            // Ajouter les valeurs au tableau approprié
            $graph1['contacts'][] = $contactsCount;
            $graph1['bureau'][] = $bureauCount;
            $graph1['chantier'][] = $chantierCount;
            $graph1['contrats'][] = $contratsCount;
            $graph1['annulations'][] = $annulationsCount;

            // Ajouter le libellé du mois
            $graph1['mois'][] = $item['libelle'];
        }
        $datas["graph1"] = $graph1;

        // SYNTHESES DES ACTIONS COMMERCIALES PAR PROGRAMME
        $table1 = []; // Tableau pour stocker le résultat final
        $lotissements = $this->subdivisionRepository->findAll();
        foreach ($lotissements as $key => $projet) {
            $commerciales = $this->userRepository->findByService("AGENCY", "Service commercial", $agency);
            $table1["LOTISSEMENT"][$key] = [
                "programe" => $projet->getSearchableTitle(),
                'array' => [] 
            ] ;
            foreach ($commerciales as $el => $commerciale) {
                $prospect = $this->prospectRepository->findCountBord($agency, $data, null, $commerciale, $projet);
                $prospectArchi = $this->prospectRepository->findCountBord($agency, $data, null, $commerciale, $projet, null, "OUI", null);
                $prospectConclus = $this->prospectRepository->findCountBord($agency, $data, null, $commerciale, $projet, null, null, "OUI");
                $appCount = $this->actionRepository->findCountBord($agency, $data,"APPEL TELEPHONIQUE", $commerciale, null, $projet);
                $mailCount = $this->actionRepository->findCountBord($agency, $data, "ENVOI MAIL", $commerciale, $projet, null);
                $chantier = $this->actionRepository->findCountBord($agency, $data,"VISITE CHANTIER", $commerciale, $projet, null);
                $bureau = $this->actionRepository->findCountBord($agency, $data,"VISITE BUREAU", $commerciale, $projet, null);

                // // Construction de l'entrée du tableau
                $table1["LOTISSEMENT"][$key]['array'][] = [
                    'comm' => $commerciale->getNom(), 
                    'prospect' => $prospect ,
                    'archives' => $prospectArchi ,
                    'conclus' => $prospectConclus ,
                    'appel' => $appCount ,
                    'mail' => $mailCount ,
                    'chantier' => $chantier ,
                    'bureau' => $bureau 
                ];
            }
        }
        $promotions = $this->promotionRepository->findAll();
        foreach ($promotions as $key => $projet) {
            $commerciales = $this->userRepository->findByService("AGENCY", "Service commercial", $agency);
            $table1["PROGRAMME"][$key] = [
                "programe" => $projet->getSearchableTitle(),
                'array' => [] 
            ] ;
            foreach ($commerciales as $el => $commerciale) {
                $prospect = $this->prospectRepository->findCountBord($agency, $data, null, $commerciale, $projet);
                $prospectArchi = $this->prospectRepository->findCountBord($agency, $data, null, $commerciale, null, $projet, "OUI", null);
                $prospectConclus = $this->prospectRepository->findCountBord($agency, $data, null, $commerciale, null, $projet, null, "OUI");
                $appCount = $this->actionRepository->findCountBord($agency, $data,"APPEL TELEPHONIQUE", $commerciale, null, $projet);
                $mailCount = $this->actionRepository->findCountBord($agency, $data, "ENVOI MAIL", $commerciale, null, $projet);
                $chantier = $this->actionRepository->findCountBord($agency, $data,"VISITE CHANTIER", $commerciale, null, $projet);
                $bureau = $this->actionRepository->findCountBord($agency, $data,"VISITE BUREAU", $commerciale, null, $projet);

                // // Construction de l'entrée du tableau
                $table1["PROGRAMME"][$key]['array'][] = [
                    'comm' => $commerciale->getNom(), 
                    'prospect' => $prospect ,
                    'archives' => $prospectArchi ,
                    'conclus' => $prospectConclus ,
                    'appel' => $appCount ,
                    'mail' => $mailCount ,
                    'chantier' => $chantier ,
                    'bureau' => $bureau 
                ];
    
            }
        }
        $table = [];
        foreach ($table1 as $key => $item) {
            foreach ($item as $key => $row) { $table[] = $row; }
        }
        $datas["table1"] = $table;

        // TABLEAU RECAPITULATIF -DES ACTIONS COMMERCIALES
        $contactsCount = $this->actionRepository->findCountBord($agency, $data, "APPEL TELEPHONIQUE");
        $bureauCount = $this->actionRepository->findCountBord($agency, $data, "VISITE BUREAU");
        $chantierCount = $this->actionRepository->findCountBord($agency, $data, "VISITE CHANTIER");
        $contratsCount = $this->actionRepository->findCountBord($agency, $data, "CONTRACTS ENVOYES");
        $annulationsCount = $this->actionRepository->findCountBord($agency, $data, "ANNULATIONS");

        // Ajouter les valeurs au tableau approprié
        $table2 = [];
        $table2['contacts'] = $contactsCount;
        $table2['bureau'] = $bureauCount;
        $table2['chantier'] = $chantierCount;
        $table2['contrats'] = $contratsCount;
        $table2['annulations'] = $annulationsCount;
        $datas["table2"] = $table2;

        // Ajouter les valeurs au pie approprié
        $pieRow = [$contactsCount, $bureauCount, $bureauCount, $chantierCount, $contratsCount, $annulationsCount];
        $datas["pieRow"] = $pieRow;
        return $datas;
    }


    public function dateRow2($dateD, $dateF){
        
        $diffWeek = $dateD->format('W') === $dateF->format('W');
        $diffMonth = $dateD->format('m') === $dateF->format('m');
        $diffYear = $dateD->format('Y') === $dateF->format('Y');

        $periods = [];

        // Si dateD et dateF sont dans la même semaine
        if ($diffWeek && $diffMonth && $diffYear) {
            $period = new \DatePeriod($dateD, new \DateInterval('P1D'), $dateF->modify('+1 day'));
            foreach ($period as $date) {
                $periods[] = [
                    'dateD' => $date->format('Y-m-d'),
                    'dateF' => $date->format('Y-m-d'),
                    'libelle' => $date->format('d-m-Y') 
    
                ];
            }
        }
        // Si dateD et dateF sont dans le même mois mais semaines différentes
        elseif ($diffMonth && $diffYear) {
            $startWeek = clone $dateD;
            $endOfFirstWeek = (clone $startWeek)->modify('sunday this week');
    
            // Première semaine : de dateD au dimanche
            $periods[] = [
                'dateD' => $startWeek->format('Y-m-d'),
                'dateF' => $endOfFirstWeek->format('Y-m-d'),
                'libelle' => 'du ' . $startWeek->format('d') . ' au ' . $endOfFirstWeek->format('d-m-Y') 
            ];
    
            // Récupérer les semaines suivantes, en commençant chaque semaine par un lundi
            $nextMonday = (clone $endOfFirstWeek)->modify('next monday');
            
            // Boucle pour les semaines entre la première semaine et la dernière
            while ($nextMonday <= $dateF) {
                $startOfWeek = clone $nextMonday;
                $endOfWeek = (clone $startOfWeek)->modify('sunday this week');

                // S'assurer que la dernière semaine ne dépasse pas la dateF
                if ($endOfWeek > $dateF) {
                    $endOfWeek = $dateF;
                }

                $periods[] = [
                    'dateD' => $startOfWeek->format('Y-m-d'),
                    'dateF' => $endOfWeek->format('Y-m-d'),
                    'libelle' => 'du ' . $startOfWeek->format('d') . ' au ' . $endOfWeek->format('d-m-Y') 
                ];

                // Avancer au lundi suivant
                $nextMonday = (clone $endOfWeek)->modify('next monday');
            }
        }
        // Si dateD et dateF sont dans la même année mais mois différents
        elseif ($diffYear) {
            $startMonth = clone $dateD;
            $endOfFirstMonth = (clone $startMonth)->modify('last day of this month');

            // Première période : de dateD à la fin du mois de dateD
            $periods[] = [
                'dateD' => $startMonth->format('Y-m-d'),
                'dateF' => $endOfFirstMonth->format('Y-m-d'),
                'libelle' => $startMonth->format('M-Y') // Ex: Feb-2024
            ];

            // Avancer au mois suivant
            $nextMonth = (clone $endOfFirstMonth)->modify('first day of next month');

            // Boucle pour les mois intermédiaires
            while ($nextMonth <= $dateF) {
                $startOfMonth = new \DateTime($nextMonth->format('Y-m-01'));
                $endOfMonth = (clone $startOfMonth)->modify('last day of this month');

                // S'assurer que la dernière période ne dépasse pas dateF
                if ($endOfMonth > $dateF) {
                    $endOfMonth = $dateF;
                }

                $periods[] = [
                    'dateD' => $startOfMonth->format('Y-m-d'),
                    'dateF' => $endOfMonth->format('Y-m-d'),
                    'libelle' => $startOfMonth->format('M-Y')
                ];

                // Avancer au mois suivant
                $nextMonth = (clone $endOfMonth)->modify('first day of next month');
            }
        }
        // Si dateD et dateF ne sont pas dans la même année
        else {
            // Début de la première période : de dateD à la fin de l'année de dateD
            $startYear = clone $dateD;
            $endOfFirstYear = (clone $startYear)->modify('last day of december');

            $periods[] = [
                'dateD' => $startYear->format('Y-m-d'),
                'dateF' => $endOfFirstYear->format('Y-m-d'),
                'libelle' => 'du ' . $startYear->format('Y') 
            ];

            // Avancer à l'année suivante
            $nextYear = (clone $endOfFirstYear)->modify('first day of january next year');

            // Boucle pour les années intermédiaires
            while ($nextYear <= $dateF) {
                $startOfYear = new \DateTime($nextYear->format('Y-01-01'));
                $endOfYear = (clone $startOfYear)->modify('last day of december');

                // S'assurer que la dernière période ne dépasse pas dateF
                if ($endOfYear > $dateF) {
                    $endOfYear = $dateF;
                }

                $periods[] = [
                    'dateD' => $startOfYear->format('Y-m-d'),
                    'dateF' => $endOfYear->format('Y-m-d'),
                    'libelle' => $startYear->format('Y') 
                ];

                // Avancer à l'année suivante
                $nextYear = (clone $endOfYear)->modify('first day of january next year');
            }
        }
    
        
        return $periods;
    }

    /**
     * Tableau de bord plate-forme WEB
     * @param Agency $agency
     * @return array
     */
    public function web(Agency $agency) {
        $datas = [];
        $dateDeb = new \DateTime((new \DateTime())->format('Y-m-01'));
        $dateFin = new \DateTime((new \DateTime())->format('Y-m-t'));
        $datas = [];
        $bill = $this->billRepository->findBy(['agency' => $agency]);
        $datas['widget']['bill'] = count($bill);
        $datas['widget']['nbrP'] = $this->ownerRepository->findCountBoard(null, null, $agency, null, null);
        $datas['widget']['nbrL'] = $this->rentalRepository->findCountBoard(null, null, $agency, null, null);
        $datas['widget']['nbrC'] = $this->customerRepository->findCountBoard(null, null, $agency, null);
        $datas['widget']['listB'] = $this->billRepository->findArrayBoard($dateDeb, $dateFin, $agency);
        $datas['widget']['package'] = $agency->getFormule() ? $agency->getFormule()->getPackage() : null;
        return $datas;
    }



    public function dateRow($dateD, $dateF){
        
        $diffWeek = $dateD->format('W') === $dateF->format('W');
        $diffMonth = $dateD->format('m') === $dateF->format('m');
        $diffYear = $dateD->format('Y') === $dateF->format('Y');

        $periods = [];

        // // Si dateD et dateF sont dans la même semaine
        // if ($diffWeek && $diffMonth && $diffYear) {
        //     $period = new \DatePeriod($dateD, new \DateInterval('P1D'), $dateF->modify('+1 day'));
        //     foreach ($period as $date) {
        //         $periods[] = [
        //             'dateD' => $date->format('Y-m-d'),
        //             'dateF' => $date->format('Y-m-d'),
        //             'libelle' => $date->format('d-m-Y') 
    
        //         ];
        //     }
        // }
        // // Si dateD et dateF sont dans le même mois mais semaines différentes
        // else
        if ($diffMonth && $diffYear) {
            $startWeek = clone $dateD;
            $endOfFirstWeek = (clone $startWeek)->modify('sunday this week');
    
            // Première semaine : de dateD au dimanche
            $periods[] = [
                'dateD' => $startWeek->format('Y-m-d'),
                'dateF' => $endOfFirstWeek->format('Y-m-d'),
                'libelle' => 'du ' . $startWeek->format('d') . ' au ' . $endOfFirstWeek->format('d-m-Y') 
            ];
    
            // Récupérer les semaines suivantes, en commençant chaque semaine par un lundi
            $nextMonday = (clone $endOfFirstWeek)->modify('next monday');
            
            // Boucle pour les semaines entre la première semaine et la dernière
            while ($nextMonday <= $dateF) {
                $startOfWeek = clone $nextMonday;
                $endOfWeek = (clone $startOfWeek)->modify('sunday this week');

                // S'assurer que la dernière semaine ne dépasse pas la dateF
                if ($endOfWeek > $dateF) {
                    $endOfWeek = $dateF;
                }

                $periods[] = [
                    'dateD' => $startOfWeek->format('Y-m-d'),
                    'dateF' => $endOfWeek->format('Y-m-d'),
                    'libelle' => 'du ' . $startOfWeek->format('d') . ' au ' . $endOfWeek->format('d-m-Y') 
                ];

                // Avancer au lundi suivant
                $nextMonday = (clone $endOfWeek)->modify('next monday');
            }
        }
        // Si dateD et dateF sont dans la même année mais mois différents
        elseif ($diffYear) {
            $startMonth = clone $dateD;
            $endOfFirstMonth = (clone $startMonth)->modify('last day of this month');

            // Première période : de dateD à la fin du mois de dateD
            $periods[] = [
                'dateD' => $startMonth->format('Y-m-d'),
                'dateF' => $endOfFirstMonth->format('Y-m-d'),
                'libelle' => $startMonth->format('M-Y') // Ex: Feb-2024
            ];

            // Avancer au mois suivant
            $nextMonth = (clone $endOfFirstMonth)->modify('first day of next month');

            // Boucle pour les mois intermédiaires
            while ($nextMonth <= $dateF) {
                $startOfMonth = new \DateTime($nextMonth->format('Y-m-01'));
                $endOfMonth = (clone $startOfMonth)->modify('last day of this month');

                // S'assurer que la dernière période ne dépasse pas dateF
                if ($endOfMonth > $dateF) {
                    $endOfMonth = $dateF;
                }

                $periods[] = [
                    'dateD' => $startOfMonth->format('Y-m-d'),
                    'dateF' => $endOfMonth->format('Y-m-d'),
                    'libelle' => $startOfMonth->format('M-Y')
                ];

                // Avancer au mois suivant
                $nextMonth = (clone $endOfMonth)->modify('first day of next month');
            }
        }
        // Si dateD et dateF ne sont pas dans la même année
        else {
            // Début de la première période : de dateD à la fin de l'année de dateD
            $startYear = clone $dateD;
            $endOfFirstYear = (clone $startYear)->modify('last day of december');

            $periods[] = [
                'dateD' => $startYear->format('Y-m-d'),
                'dateF' => $endOfFirstYear->format('Y-m-d'),
                'libelle' => 'du ' . $startYear->format('Y') 
            ];

            // Avancer à l'année suivante
            $nextYear = (clone $endOfFirstYear)->modify('first day of january next year');

            // Boucle pour les années intermédiaires
            while ($nextYear <= $dateF) {
                $startOfYear = new \DateTime($nextYear->format('Y-01-01'));
                $endOfYear = (clone $startOfYear)->modify('last day of december');

                // S'assurer que la dernière période ne dépasse pas dateF
                if ($endOfYear > $dateF) {
                    $endOfYear = $dateF;
                }

                $periods[] = [
                    'dateD' => $startOfYear->format('Y-m-d'),
                    'dateF' => $endOfYear->format('Y-m-d'),
                    'libelle' => $startYear->format('Y') 
                ];

                // Avancer à l'année suivante
                $nextYear = (clone $endOfYear)->modify('first day of january next year');
            }
        }
    
        
        return $periods;
    }

    public function month($dateD, $dateF) 
    {
        $m = [];
        $interval = ((int)($dateD->diff($dateF))->format('%m'));
        $nbrMois = $interval > 0 ? $interval : 1;
        $first = "first day of " . $dateD->format('M') . " " . $dateD->format('Y');
        $today = new \DateTime($first);
        $m[] = $today->format('Y-m-01') . ',' . $today->format('Y-m-t');
        for ($i = 1; $i <= $nbrMois; $i++) {
            $date = $nbrMois > 1 ? $today->modify('next month') : null;
            if($date) {
                $m[] = $today->format('Y-m-01') . ',' . $today->format('Y-m-t');
            }
        }
        return $m;
    }

    /**
     * Validation
     * @param object $data
     * @param Agency|null $agency
     * @return void
     */
    public function chechRequirements(object $data, ?Agency $agency){
        if (empty($data->type)) {
            throw new ExceptionApi("Votre requete ne peut aboutir.",
            ['msg' => "Votre requete ne peut aboutir."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!$agency) {
            throw new ExceptionApi("Veuillez spécifier l'agence concerné.",
            ['msg' => "Veuillez spécifier l'agence concerné."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($this->user->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'etes pas autorisé à avoir accès a ces données.",
            ['msg' => "Vous n'etes pas autorisé à avoir accès a ces données."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }   
}
