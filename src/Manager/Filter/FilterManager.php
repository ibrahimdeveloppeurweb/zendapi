<?php

namespace App\Manager\Filter;

use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OwnerManager;
use App\Manager\Client\TenantManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\DayRepository;
use App\Repository\Client\LotRepository;
use App\Repository\Extra\RoleRepository;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\RentRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\IsletRepository;
use App\Repository\Client\OffreRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\QuoteRepository;
use App\Repository\Client\RenewRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Admin\ServiceRepository;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Client\FamilyRepository;
use App\Repository\Client\MutateRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\TicketRepository;
use App\Repository\Client\FundingRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\MailSmsRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\ProductRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Budget\TypeLoadRepository;
use App\Repository\Client\BuildingRepository;
use App\Repository\Client\CategoryRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\HomeTypeRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\ProviderRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\WorksiteRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Client\InventoryRepository;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\RessourceRepository;
use App\Repository\Client\SubFamilyRepository;
use App\Repository\Client\TerminateRepository;
use App\Repository\Trustee\TantiemeRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ProductionRepository;
use App\Manager\Dashboard\DashboardOwnerManager;
use App\Repository\Client\ElectriciteRepository;
use App\Repository\Client\FundRequestRepository;
use App\Repository\Client\ReservationRepository;
use App\Repository\Client\SubdivisionRepository;
use App\Repository\Provider\InvoiceCoRepository;
use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Billing\TransactionRepository;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\EquipmentRepository;
use App\Repository\Client\RenewMandateRepository;
use App\Repository\Client\InvoiceFolderRepository;
use App\Repository\Client\ShortContractRepository;
use App\Repository\Trustee\FundsPaymentRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\PaymentFundingRepository;
use App\Repository\Trustee\MandateSyndicRepository;
use App\Repository\Client\FolderTerminateRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Client\PaymentCustomerRepository;
use App\Repository\Trustee\InfrastructureRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use App\Repository\Client\TerminateMandateRepository;
use App\Repository\Provider\InvoicePaymentRepository;
use App\Repository\Provider\ProviderContractRepository;
// use App\Repository\Client\PaymentPreservationRepository;
use App\Repository\Client\PaymentPreservationRepository;
use App\Repository\Client\QuoteOwnerRepository;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Provider\InvoiceCoOwnerRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FilterManager
{
    /** @var User */
    private $user;
    private $dayRepository;
    private $lotRepository;
    private $userRepository;
    private $homeRepository;
    private $rentRepository;
    private $roleRepository;
    private $shortRepository;
    private $quoteRepository;
    private $houseRepository;
    private $spentRepository;
    private $ownerRepository;
    private $renewRepository;
    private $isletRepository;
    private $offreRepository;
    private $ticketRepository;
    private $contraintManager;
    private $supplyRepository;
    private $noticeRepository;
    private $rentalRepository;
    private $tenantRepository;
    private $mutateRepository;
    private $mandateRepository;
    private $productRepository;
    private $serviceRepository;
    private $invoiceRepository;
    private $fundingRepository;
    private $paymentRepository;
    private $mailSmsRepository;
    private $customerRepository;
    private $contractRepository;
    private $categoryRepository;
    private $penalityRepository;
    private $worksiteRepository;
    private $homeTypeRepository;
    private $treasuryRepository;
    private $providerRepository;
    private $prospectRepository;
    private $inventoryRepository;
    private $repaymentRepository;
    private $promotionRepository;
    private $terminateRepository;
    private $productionRepository;
    private $transactionRepository;
    private $subdivisionRepository;
    private $fundRequestRepository;
    private $constructionRepository;
    private $renewMandateRepository;
    private $invoiceFolderRepository;
    private $folderCustomerRepository;
    private $paymentFundingRepository;
    private $paymentCustomerRepository;
    private $folderTerminateRepository;
    private $terminateMandateRepository;
    private $paymentRepaymentRepository;
    private $buildingRepository;
    private $tenantManager;
    private $ownerManager;
    private $trusteeRepository;
    private $mandateSyndicRepository;
    private $houseCoRepository;
    private $homeCoRepository;
    private $infrastructureRepository;
    private $tantiemeRepository;
    private $fundsApealRepository;
    private $fundsPaymentRepository;
    private $invoiceCoRepository;
    private $budgetRepository;
    private $typeLoadRepository;
    private $loadCategoryRepository;
    private $invoicePaymentRepository;
    private $providerContractRepository;
    private $familyRepository;
    private $electriciteRepository;
    private $subFamilyRepository;
    private $dashboardOwnerManager;
    private $reservationRepository;
    private $ressourceRepository;
    private $withdrawllRepository;
    private $paymentPreservationRepository;
    private $equipmentRepository;
    private $ownerCoRepository;
    private $quoteOwnerRepository;
    private $invoiceCoOwnerRepository;
    public function __construct(
        DayRepository $dayRepository,
        LotRepository $lotRepository,
        UserRepository $userRepository,
        HomeRepository $homeRepository,
        RentRepository $rentRepository,
        RoleRepository $roleRepository,
        OffreRepository $offreRepository,
        QuoteRepository $quoteRepository,
        IsletRepository $isletRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        SpentRepository $spentRepository,
        RenewRepository $renewRepository,
        TicketRepository $ticketRepository,
        ContraintManager $contraintManager,
        SupplyRepository $supplyRepository,
        NoticeRepository $noticeRepository,
        TenantRepository $tenantRepository,
        MutateRepository $mutateRepository,
        RentalRepository $rentalRepository,
        TokenStorageInterface $tokenStorage,
        ProductRepository $productRepository,
        ServiceRepository $serviceRepository,
        FundingRepository $fundingRepository,
        InvoiceRepository $invoiceRepository,
        MandateRepository $mandateRepository,
        PaymentRepository $paymentRepository,
        MailSmsRepository $mailSmsRepository,
        PenalityRepository $penalityRepository,
        HomeTypeRepository $homeTypeRepository,
        BuildingRepository $buildingRepository,
        ContractRepository $contractRepository,
        CategoryRepository $categoryRepository,
        ProviderRepository $providerRepository,
        TreasuryRepository $treasuryRepository,
        CustomerRepository $customerRepository,
        InventoryRepository $inventoryRepository,
        ShortContractRepository $shortRepository,
        PromotionRepository $promotionRepository,
        ProspectRepository $prospectRepository,
        WorksiteRepository $worksiteRepository,
        RepaymentRepository $repaymentRepository,
        TerminateRepository $terminateRepository,
        ProductionRepository $productionRepository,
        TransactionRepository $transactionRepository,
        FundRequestRepository $fundRequestRepository,
        SubdivisionRepository $subdivisionRepository,
        ConstructionRepository $constructionRepository,
        RenewMandateRepository $renewMandateRepository,
        InvoiceFolderRepository $invoiceFolderRepository,
        FolderCustomerRepository $folderCustomerRepository,
        PaymentFundingRepository $paymentFundingRepository,
        PaymentCustomerRepository $paymentCustomerRepository,   
        FolderTerminateRepository $folderTerminateRepository,
        TerminateMandateRepository $terminateMandateRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository,
        TenantManager $tenantManager,
        OwnerManager $ownerManager,
        TrusteeRepository $trusteeRepository,
        MandateSyndicRepository $mandateSyndicRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        InfrastructureRepository $infrastructureRepository,
        TantiemeRepository $tantiemeRepository,
        FundsApealRepository $fundsApealRepository,
        ElectriciteRepository $electriciteRepository,
        FundsPaymentRepository $fundsPaymentRepository,
        InvoiceCoRepository $invoiceCoRepository,
        LoadCategoryRepository $loadCategoryRepository,
        BudgetRepository $budgetRepository,
        TypeLoadRepository $typeLoadRepository,
        InvoicePaymentRepository $invoicePaymentRepository,
        ProviderContractRepository $providerContractRepository,
        PaymentPreservationRepository $paymentPreservationRepository,
        FamilyRepository $familyRepository,
        SubFamilyRepository $subFamilyRepository,
        DashboardOwnerManager $dashboardOwnerManager,
        ReservationRepository $reservationRepository,
        RessourceRepository $ressourceRepository,
        WithdrawllRepository $withdrawllRepository,
        EquipmentRepository  $equipmentRepository,
        OwnerCoRepository $ownerCoRepository,
        QuoteOwnerRepository $quoteOwnerRepository,
        InvoiceCoOwnerRepository $invoiceCoOwnerRepository,
    ){
        $this->dayRepository = $dayRepository;
        $this->lotRepository = $lotRepository;
        $this->userRepository = $userRepository;
        $this->homeRepository = $homeRepository;
        $this->roleRepository = $roleRepository;
        $this->rentRepository = $rentRepository;
        $this->offreRepository = $offreRepository;
        $this->quoteRepository = $quoteRepository;
        $this->isletRepository = $isletRepository;
        $this->renewRepository = $renewRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->shortRepository = $shortRepository;
        $this->spentRepository = $spentRepository;
        $this->ticketRepository = $ticketRepository;
        $this->contraintManager = $contraintManager;
        $this->supplyRepository = $supplyRepository;
        $this->noticeRepository = $noticeRepository;
        $this->rentalRepository = $rentalRepository;
        $this->tenantRepository = $tenantRepository;
        $this->mutateRepository = $mutateRepository;
        $this->serviceRepository = $serviceRepository;
        $this->productRepository = $productRepository;
        $this->mandateRepository = $mandateRepository;
        $this->paymentRepository = $paymentRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->fundingRepository = $fundingRepository;
        $this->mailSmsRepository = $mailSmsRepository;
        $this->prospectRepository = $prospectRepository;
        $this->providerRepository = $providerRepository;
        $this->buildingRepository = $buildingRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->contractRepository = $contractRepository;
        $this->categoryRepository = $categoryRepository;
        $this->customerRepository = $customerRepository;
        $this->penalityRepository = $penalityRepository;
        $this->homeTypeRepository = $homeTypeRepository;
        $this->inventoryRepository = $inventoryRepository;
        $this->worksiteRepository = $worksiteRepository;
        $this->promotionRepository = $promotionRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->terminateRepository = $terminateRepository;
        $this->productionRepository = $productionRepository;
        $this->fundRequestRepository = $fundRequestRepository;
        $this->transactionRepository = $transactionRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->constructionRepository = $constructionRepository;
        $this->renewMandateRepository = $renewMandateRepository;
        $this->invoiceFolderRepository = $invoiceFolderRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
        $this->folderTerminateRepository = $folderTerminateRepository;
        $this->terminateMandateRepository = $terminateMandateRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->mandateSyndicRepository = $mandateSyndicRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->fundsPaymentRepository = $fundsPaymentRepository;
        $this->tantiemeRepository = $tantiemeRepository;                                                                                                                                                                                                                                                                                                                                                                                                                                               
        $this->invoiceCoRepository =  $invoiceCoRepository;
        $this->budgetRepository = $budgetRepository;
        $this->typeLoadRepository = $typeLoadRepository;
        $this->electriciteRepository = $electriciteRepository;
        $this->loadCategoryRepository = $loadCategoryRepository;
        $this->dashboardOwnerManager = $dashboardOwnerManager; 
        $this->invoicePaymentRepository = $invoicePaymentRepository; 
        $this->paymentPreservationRepository = $paymentPreservationRepository;
        $this->providerContractRepository = $providerContractRepository;
        $this->reservationRepository = $reservationRepository;
        $this->withdrawllRepository = $withdrawllRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->tenantManager = $tenantManager;
        $this->ownerManager = $ownerManager;

        $this->familyRepository = $familyRepository;
        $this->ressourceRepository = $ressourceRepository;
        $this->equipmentRepository = $equipmentRepository;
        $this->ownerCoRepository = $ownerCoRepository;

        $this->quoteOwnerRepository = $quoteOwnerRepository;
        $this->invoiceCoOwnerRepository = $invoiceCoOwnerRepository;
        
       
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function validation(object $data, ?string $uuid, Agency $agency): array
    {
        $user = $this->userRepository->findOneByUuid($uuid);

        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];
        if($data->type === 'PAIEMENT'){
            $datas = $this->paymentRepository->findValidation($agency, $user, $data);
        } elseif ($data->type === 'PAIEMENT-VENTE'){
            $datas = $this->paymentCustomerRepository->findValidation($agency, $user, $data);
        } elseif ($data->type === 'CONTRAT'){
            $datas = $this->contractRepository->findValidation($agency, $user, $data);
        } elseif ($data->type === 'FOLDER'){
            $datas = $this->folderCustomerRepository->findValidation($agency, $user, $data);
        } elseif ($data->type === 'REVERSEMENT'){
            $datas = $this->repaymentRepository->findValidation($agency, $user, $data);
        } elseif ($data->type === 'ETAT'){
            $datas = $this->inventoryRepository->findValidation($agency, $user, $data);
        } elseif ($data->type === 'RESILIATION'){
            $datas = $this->terminateRepository->findValidation($agency, $user, $data);
        }elseif ($data->type === 'RESILIATION-DOSSIER'){
            $datas = $this->folderTerminateRepository->findValidation($agency, $user, $data);
        }elseif ($data->type === 'RENOUVELLEMENT'){
            $datas = $this->renewRepository->findValidation($agency, $user, $data);
        }elseif ($data->type === 'MUTATION'){
            // $datas = $this->dashboardOwnerManager->findValidation(($agency, $user, $data);
        }elseif ($data->type === 'APPROVISIONNEMNT'){
            $datas = $this->mandateRepository->findValidation($agency, $user, $data);
        }elseif ($data->type === 'APPROVISIONNEMNT'){
            $datas = $this->supplyRepository->findValidation($agency, $user, $data);
        }elseif ($data->type === 'DEPENSE'){
            $datas = $this->spentRepository->findValidation($agency, $user, $data);
        }elseif ($data->type === 'DEMANDE'){
            $datas = $this->fundRequestRepository->findValidation($agency, $user, $data);
        }
        
        return $datas;
    }
       

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function owner(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $owner = ($uuid) ? $this->ownerRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'PROPRIETAIRE'){
            $res = $this->ownerRepository->findFilter($data, $agency, $this->user);
            $datas = $this->ownerManager->withoutOnlyOutdatedMandates($res);
            if (isset($data->etat) && $data->etat === "AUCUN") {
                $datas = $this->ownerManager->withOnlyNoMandates($datas);
            }
        } elseif ($data->type === 'BIEN'){
            $datas = $this->houseRepository->findFilter($data, $owner, $agency, $this->user);
        } elseif ($data->type === 'LOCATIVE'){
            $datas = $this->rentalRepository->findFilter($data, $owner, $agency, $this->user);
        } elseif ($data->type === 'MANDAT'){
            $datas = $this->mandateRepository->findFilter($data, $owner, $agency, $this->user);
        } elseif ($data->type === 'REVERSEMENT'){
            $datas = $this->repaymentRepository->findFilter($data, $owner, $agency, $this->user);
        }  elseif ($data->type === 'RETRAIT'){
            $datas = $this->withdrawllRepository->findFilter($data, $owner, $agency);
        } elseif ($data->type === 'RENOUVELLEMENT_M'){
            $datas = $this->renewMandateRepository->findFilter($data, $owner, $agency, $this->user);
        } elseif ($data->type === 'RESILIATION_M'){
            $datas = $this->terminateMandateRepository->findFilter($data, $owner, $agency, $this->user);
        }elseif ($data->type === 'DASHBOARD'){
            $datas = $this->dashboardOwnerManager->owner($data, $agency, $owner);
        }elseif ($data->type === 'LOT'){
            $ownerCo = $this->ownerCoRepository->findOneByUuid($data->uuid);
            $datas = $this->homeCoRepository->findFilter($data, $agency, null,$ownerCo);
        }
        
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function tenant(object $data, ?string $uuid, Agency $agency): array
    {
       
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $tenant = ($uuid) ? $this->tenantRepository->findOneByUuid($uuid): null;
        $tenantId = $tenant ? $tenant->getId() : null; 
        $datas = [];
        if($data->type === 'LOCATAIRE'){
            $res = $this->tenantRepository->findFilter($data, $agency, $this->user);
            $datas = $this->tenantManager->withoutOnlyOutdatedContracts($res);
        } elseif ($data->type === 'ARCHIVE'){
            $datas = $this->tenantRepository->findFilter($data, $agency, $this->user, true);            
        }  elseif ($data->type === 'CONTRAT'){
            $datas = $this->contractRepository->findFilter($data, $tenantId, $agency, $this->user);            
        } elseif ($data->type === 'AUTRE'){
            $datas = $this->invoiceRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'ETAT'){
            $datas = $this->inventoryRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'FACTRESILIATION'){
            $data->type = 'RESILIATION';
            $datas = $this->invoiceRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'LOYER'){
            $datas = $this->rentRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'PENALITE'){
            $datas = $this->penalityRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'ENTREE'){
            $datas = $this->invoiceRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'PAIEMENT'){
            $datas = $this->paymentRepository->findFilter($data, $tenant, $agency, $this->user);
          
        } elseif ($data->type === 'RENEW'){
            $datas = $this->renewRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'AVIS'){
            $datas = $this->noticeRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'RESILIATION'){
            $datas = $this->terminateRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'FILTRE_MOBILE'){
            $datas = $this->invoiceRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'COURT-TERME'){
            $datas = $this->invoiceRepository->findFilter($data, $tenant, $agency, $this->user);
        } elseif ($data->type === 'SHORT_CONTRACT'){
            $datas = $this->shortRepository->findFilter($data, $tenant, $agency);
        } elseif ($data->type === 'ELECTRICITE'){
            $datas = $this->electriciteRepository->findFilter($data, $tenant, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function customer(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $customer = ($uuid) ? $this->customerRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'CLIENT'){
            $datas = $this->customerRepository->findFilter($data, $agency);
        } elseif ($data->type === 'DOSSIER'){
            $datas = $this->folderCustomerRepository->findFilter($data, $customer, $agency);
        } elseif ($data->type === 'FACTURE'){
            $datas = $this->invoiceFolderRepository->findFilter($data, $customer, $agency);
        } elseif ($data->type === 'PAIEMENT'){
            $datas = $this->paymentCustomerRepository->findFilter($data, $customer, $agency);
        } elseif ($data->type === 'MUTATION'){
            $datas = $this->mutateRepository->findFilter($data, $customer, $agency);
        } elseif ($data->type === 'RESILIATION'){
            $datas = $this->folderTerminateRepository->findFilter($data, $customer, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function provider(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $provider = ($uuid) ? $this->providerRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'PRESTATAIRE'){
            $datas = $this->providerRepository->findFilter($data, $agency);
        }elseif ($data->type === 'DEVIS'){
            $datas = $this->quoteRepository->findFilter($data, $provider, $agency);                     
        }elseif ($data->type === 'PRODUIT'){
            $datas = $this->productRepository->findFilter($data, $agency);                     
        }elseif ($data->type === 'CONTRAT'){
            $datas = $this->providerContractRepository->findFilter($data, $agency);                     
        } elseif ($data->type === 'FAMILY'){
            $datas = $this->familyRepository->findFilter($data, $agency);                     
        } elseif ($data->type === 'SUBFAMILY'){
            $datas = $this->subFamilyRepository->findFilter($data, $agency);                     
        }      
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function construction(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $construction = ($uuid) ? $this->constructionRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'INTERVENTION'){
            $datas = $this->constructionRepository->findFilter($data, $agency);
        } elseif($data->type === 'DEVIS'){
            $datas = $this->quoteRepository->findFilter($data, $construction, $agency);
        } elseif($data->type === 'BON'){
            $datas = $this->quoteRepository->findFilter($data, $construction, $agency, true);
        } elseif($data->type === 'FACTURE'){
            $datas = $this->invoiceCoRepository->findFilter($data, $construction, $agency);
        } elseif($data->type === 'FINANCEMENT'){
            $datas = $this->fundingRepository->findFilter($data, $construction, $agency);
        } elseif($data->type === 'REALISATION'){
            $datas = $this->productionRepository->findFilter($data, $construction, $agency);
        } elseif($data->type === 'PAIEMENT'){
            $datas = $this->paymentFundingRepository->findFilter($data, $construction, null, $agency);
        }elseif($data->type === 'DEVIS_OWNER'){
            $datas = $this->quoteOwnerRepository->findFilter($data, $construction, $agency);
        } elseif($data->type === 'BON_OWNER'){
            $datas = $this->quoteOwnerRepository->findFilter($data, $construction, $agency, true);
        } elseif($data->type === 'FACTURE_OWNER'){
            $datas = $this->invoiceCoOwnerRepository->findFilter($data, $construction, $agency);
        } 
        return $datas;
    }
    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function promotion(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $promotion = ($uuid) ? $this->promotionRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'PROMOTION'){
            $datas = $this->promotionRepository->findFilter($data, $agency, null);
        } elseif ($data->type === 'SOUS_PROMOTION'){
            $datas = $this->promotionRepository->findFilter($data, $agency, $promotion);
        } elseif ($data->type === 'BUILDING'){
            $datas = $this->buildingRepository->findFilter($data, $promotion, $agency);
        } elseif ($data->type === 'MAISON'){
            $datas = $this->homeRepository->findFilter($data, $promotion, $agency);
        } elseif ($data->type === 'HOMETYPE'){
            $datas = $this->homeTypeRepository->findFilter($data,  $agency);
        } elseif ($data->type === 'TYPE_CHANTIER'){
            $datas = $this->worksiteRepository->findFilter($data,  $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function subdivision(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $subdivision = ($uuid) ? $this->subdivisionRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'LOTISSEMENT'){
            $datas = $this->subdivisionRepository->findFilter($data, $agency);
        } elseif ($data->type === 'ILOT'){
            $datas = $this->isletRepository->findFilter($data, $subdivision, $agency);
        } elseif ($data->type === 'LOT'){
            $datas = $this->lotRepository->findFilter($data, $subdivision, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function treasury(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $treasury = ($uuid) ? $this->treasuryRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'TRESORERIE'){
            $datas = $this->treasuryRepository->findFilter($data, $agency);
        } elseif ($data->type === 'JOURNEE'){
            $datas = $this->dayRepository->findFilter($data, $treasury, $agency);
        } elseif ($data->type === 'DEPENSE'){
            $datas = $this->spentRepository->findFilter($data, $treasury, $agency);

        } elseif ($data->type === 'APPROVISIONNEMENT'){
            $datas = $this->supplyRepository->findFilter($data, $treasury, $agency);
        } elseif ($data->type === 'FINANCEMENT'){
            $datas = $this->paymentFundingRepository->findFilter($data, null, $treasury, $agency);
        } elseif ($data->type === 'LOCATAIRE'){
            $datas = $this->paymentRepository->findFilterByTreasury($data, $treasury, $agency);
        }  elseif ($data->type === 'DEMANDE'){
            $datas = $this->fundRequestRepository->findFilterByTreasury($data, $treasury, $agency);
        } elseif ($data->type === 'CLIENT'){
            $datas = $this->paymentCustomerRepository->findFilterByTreasury($data, $treasury, $agency);
        } elseif ($data->type === 'REVERSEMENT'){
            $datas = $this->paymentRepaymentRepository->findFilterByTreasury($data, $treasury, $agency);
        } elseif ($data->type === 'TRANSACTION'){
            $datas = $this->transactionRepository->findFilter($data, $treasury, $agency);
        } elseif($data->type === 'FUNDS_PAYMENT') {
            $datas = $this->fundsPaymentRepository->treasuryFilter($data, $treasury, $agency);
        } elseif($data->type === 'TIERS') {
            $datas = $this->invoicePaymentRepository->findFilter($data, $treasury, $agency);
        } elseif($data->type === 'RESERVATION') {
            // $datas = $this->paymentPreservationRepository->findFilter($data, null, $treasury, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function fundRequest(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $fund = ($uuid) ? $this->fundRequestRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'DEMANDE'){
            $datas = $this->fundRequestRepository->findFilter($data, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function ticket(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];
        if($data->type === 'TICKET'){
            if (isset($data->step)) {
                $datas = $this->ticketRepository->findFilter($data, $agency);
            }else {
                $tickets = $this->ticketRepository->findFilter($data, $agency);
                $datas['ticket'] = $tickets;
                $name = $data->name;
                $constructions = $this->constructionRepository->findFilter($data, $agency, $name);
                $datas['construction'] = $constructions;
            }
        }elseif($data->type === 'CATEGORY'){
            $datas = $this->categoryRepository->findFilter($data, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function user(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $user = ($uuid) ? $this->userRepository->findOneByUuid($uuid): null;
        $datas = [];
        if($data->type === 'USER'){
            $datas = $this->userRepository->findFilter($data, $agency);
        } elseif ($data->type === 'PERMISSION') {
            $datas = $this->roleRepository->findFilter($data, $user, $agency);
        } elseif ($data->type === 'SERVICE') {
            $datas = $this->serviceRepository->findFilter($data, $user, $agency);
        }
        return $datas;
    }


    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function crm(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $user = ($uuid) ? $this->userRepository->findOneByUuid($uuid): null;
        $datas = [];
        $archiver = $data->type === 'PROSPECT' ? 'NON' : 'OUI'; 
        if($data->type === 'PROSPECT' || $data->type === 'ARCHIVER'){
            $chef = $agency && $agency->getSite() ? $agency->getSite()->getChef() : null;
            if($chef && $chef->getId() == $this->user->getId()){
                $datas = $this->prospectRepository->findFilter($data, $agency, 'ACHAT', null, $archiver);
            }else {
                $datas = $this->prospectRepository->findFilter($data, $agency, 'ACHAT', $this->user, $archiver);
            }
        } elseif ($data->type === 'PROSPECT_LOCATION') {
            $chef = $agency && $agency->getSite() ? $agency->getSite()->getChef() : null;
            if($chef && $chef->getId() == $this->user->getId()){
                $datas = $this->prospectRepository->findFilter($data, $agency, 'LOCATION', null, $archiver);
            }else {
                $datas = $this->prospectRepository->findFilter($data, $agency, 'LOCATION', $this->user, null, $archiver);
            }
        }  elseif ($data->type === 'OFFRE') {
            $datas = $this->offreRepository->findFilter($data, $agency, $user);
        } elseif ($data->type === 'RESERVATION') {
            $chef = $agency && $agency->getSite() ? $agency->getSite()->getChef() : null;
            if($chef && $chef->getId() == $this->user->getId()){
                $datas = $this->reservationRepository->findFilter($data, $agency, 'ACHAT', null, $archiver);
            }else {
                $datas = $this->reservationRepository->findFilter($data, $agency, 'ACHAT', $this->user, null, $archiver);
            }
        } elseif ($data->type === 'PAIEMENT') {
            $datas = $this->paymentPreservationRepository->findFilter($data, null, $user, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function maps(object $data, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];
        if($data->type === 'BIEN'){
            $datas = $this->houseRepository->findFilter($data, null, $agency);
        } elseif ($data->type === 'PROMOTION'){
            $datas = $this->promotionRepository->findFilter($data, $agency);
        } elseif ($data->type === 'LOTISSEMENT'){
            $datas = $this->subdivisionRepository->findFilter($data, $agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function calendrier(object $data, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];
        if($data->type === 'CONTRAT'){
            $datas = $this->contractRepository->findFilter($data, null, $agency);
        } elseif ($data->type === 'MANDAT'){
            $datas = $this->mandateRepository->findFilter($data,null, $agency);
        } elseif ($data->type === 'DOSSIER'){
            $datas = $this->folderCustomerRepository->findFilter($data, null ,$agency);
        }
        return $datas;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function mailSms(object $data, Agency $agency)
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];
        $datas = $this->mailSmsRepository->findFilter($data, $agency);
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function trustee(object $data, ?string $uuid, Agency $agency): array
    {
      
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);

        $trustee = ($uuid) ? $this->trusteeRepository->findOneByUuid($uuid): null;
        $datas = [];

        if($data->type === 'SYNDIC'){
            $datas = $this->trusteeRepository->findFilter($data, $agency);
        } 
        elseif ($data->type === 'MANDAT'){
            $datas = $this->mandateSyndicRepository->findFilter($data, $agency, $trustee);
        } 
        elseif ($data->type === 'LOT'){
            if (isset($data->categorie) && $data->categorie === 'VERTICAL'){
                $datas = $this->houseCoRepository->findFilter($data, $agency, $trustee);
            }
            else if (isset($data->categorie) && $data->categorie === 'HORIZONTAL'){
                
                $datas = $this->homeCoRepository->findFilter($data, $agency, $trustee);
            }
            else{
                $trustee =  $this->trusteeRepository->findOneByUuid($data->syndic);
                $datas = $this->homeCoRepository->findFilter($data, $agency, $trustee);
            }
        }
        elseif ($data->type === 'HOUSE_CO'){
            $datas = $this->houseCoRepository->findFilter($data, $agency, $trustee);
        } 
        elseif ($data->type === 'HOME_CO'){
            $datas = $this->homeCoRepository->findFilter($data, $agency, $trustee);
        } 
        elseif ($data->type === 'INFRASTRUCTURE'){
            $datas = $this->infrastructureRepository->findFilter($data, $agency, $trustee);
        } 
        elseif ($data->type === 'APPEL'){
            $datas = $this->fundsApealRepository->findFilter($data, $agency, $trustee);
        } 
        elseif ($data->type === 'PROVISION'){
            $datas = $this->fundsPaymentRepository->findFilter($data, $agency, $trustee);
        } 
        else if($data->type === 'PROPRIETAIRE'){
            $datas = $this->ownerRepository->findFilter($data, $agency, $trustee);
        }elseif ($data->type === 'CO-PROPRIETAIRE') {
            $trustee =  $this->trusteeRepository->findOneByUuid($data->syndic);
            $datas = $this->ownerCoRepository->findFilter($data, $agency, $trustee);
        }else if($data->type === 'FACTURE'){
            if ($trustee) {
                $data->syndic = $trustee->getId();
                $datas = $this->invoiceCoRepository->findFilter($data, null, $agency);
            }
        }else if($data->type === 'DEVIS'){
            if ($trustee) {
                $data->syndic = $trustee->getId();
                $datas = $this->quoteRepository->findFilter($data,null, $agency);
            }
        }else if($data->type === 'FOURNISSEUR'){
            if ($trustee) {
                $data->syndic = $trustee->getId();
                $datas = $this->providerRepository->findFilter($data, $agency);
            }
        }else if($data->type === 'INTERVENTION'){
            if ($trustee) {
                $data->syndic = $trustee->getId();
                $datas = $this->constructionRepository->findFilter($data, $agency);
            }
        }elseif($data->type === 'PROPRIETAIRE'){
            $res = $this->ownerRepository->findFilter($data, $agency, $this->user);
            $datas = $this->ownerManager->withoutOnlyOutdatedMandates($res);
            if (isset($data->etat) && $data->etat === "AUCUN") {
                $datas = $this->ownerManager->withOnlyNoMandates($datas);
            }
        } elseif ($data->type === 'BIEN'){
            $datas = $this->houseRepository->findFilter($data, null, $agency, $this->user);
        } elseif ($data->type === 'LOCATIVE'){
            $datas = $this->rentalRepository->findFilter($data, null, $agency, $this->user);
        } 
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function budget(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);

        $budget = ($uuid) ? $this->budgetRepository->findOneByUuid($uuid): null;
        $datas = [];
        
        if($data->type === 'BUDGET'){
            $datas = $this->budgetRepository->findFilter($data, $agency);
        } elseif ($data->type === 'CATEGORY'){
            $datas = $this->loadCategoryRepository->findFilter($data, $agency, $budget);
        } elseif ($data->type === 'TYPE_LOAD'){
            $datas = $this->typeLoadRepository->findFilter($data, $agency, $budget);
        } elseif ($data->type === 'ETAT_BUDGETAIRE'){            
            $datas = $this->budgetRepository->findEtatBugetaire($budget , $data);
        } elseif ($data->type === 'ETAT_FINANCIER'){            
            $datas = $this->budgetRepository->findEtatFinancier($budget ,$data);
        }     
        return $datas;
    }

    /**
     * @param object $data
     * @param string|null $uuid
     * @param Agency $agency
     * @return array
     */
    public function ressource(object $data, ?string $uuid, Agency $agency): array
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);

        $ressource = ($uuid) ? $this->ressourceRepository->findOneByUuid($uuid): null;
        $datas = [];
        
        if($data->type === 'RESSOURCE'){
            $datas = $this->ressourceRepository->findFilter($data, $agency);
        }     
        return $datas;
    }

    
    /**
     * @param object $data
     * @param Agency $agency
     * @return array
     */
    public function equipement(object $data, Agency $agency)
    {
        $this->contraintManager->actif(AgencyHelper::agency($this->user));
        $this->chechRequirements($data, $agency);
        $datas = [];
        $datas = $this->equipmentRepository->findFilter($data, $agency);
        return $datas;
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function chechRequirements(object $data, Agency $agency)
    {
        if (empty($data->type)) {
            throw new ExceptionApi("Votre requete ne peut aboutir.",
            ['msg' => 'Votre requete ne peut aboutir.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!$agency) {
            throw new ExceptionApi("Veuillez spécifier l'agence concerné.",
            ['msg' => "Veuillez spécifier l'agence concerné."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($this->user->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'etes pas autorisé à avoir accès a ces données.",
            ['msg' => "Vous n'etes pas autorisé à avoir accès a ces données"], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}