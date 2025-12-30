<?php

namespace App\Manager\Web;

use App\Helpers\DateHelper;
use App\Exception\ExceptionApi;
use App\Repository\Client\SpentRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\SubdivisionRepository;
use App\Repository\Client\FundRequestRepository;
use App\Repository\Client\PaymentFundingRepository;
use App\Repository\Client\PaymentCustomerRepository;
use App\Repository\Client\PaymentRepaymentRepository;

class DashboardWebManager
{
    private $spentRepository;
    private $fundRepository;
    private $ownerRepository;
    private $houseRepository;
    private $agencyRepository;
    private $supplyRepository;
    private $tenantRepository;
    private $paymentRepository;
    private $customerRepository;
    private $providerRepository;
    private $promotionRepository;
    private $subdivisionRepository;
    private $paymentFundingRepository;
    private $paymentCustomerRepository;
    private $paymentRepaymentRepository;
    public function __construct( 
        SpentRepository $spentRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        SupplyRepository $supplyRepository,
        TenantRepository $tenantRepository,
        PaymentRepository $paymentRepository,
        FundRequestRepository $fundRepository,
        CustomerRepository $customerRepository,
        ProviderRepository $providerRepository,
        PromotionRepository $promotionRepository,
        SubdivisionRepository $subdivisionRepository,
        PaymentFundingRepository $paymentFundingRepository,
        PaymentCustomerRepository $paymentCustomerRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository
    ) {
        $this->fundRepository = $fundRepository;
        $this->spentRepository = $spentRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->supplyRepository = $supplyRepository;
        $this->agencyRepository = $agencyRepository;
        $this->tenantRepository = $tenantRepository;
        $this->paymentRepository = $paymentRepository;
        $this->customerRepository = $customerRepository;
        $this->providerRepository = $providerRepository;
        $this->promotionRepository = $promotionRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
    }

    public function dashboard($agency){
        $agency = $this->agencyRepository->findOneByUuid($agency);
        $this->chechRequirements($agency);
        $datas = [];
        $dateD = new \DateTime('01'  . '-' . '01'  . '-' .(new \DateTime('now'))->format('Y'));
        $dateF = new \DateTime('31'  . '-' . '12'  . '-' .(new \DateTime('now'))->format('Y'));
    
        $mois = $this->month($dateD, $dateF); $dateF;
        foreach ($mois as $list) {
            $tab = explode(",", $list);
            $tmp = [];
            $tmp['dem'] = $this->fundRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), null, $agency, 'SUM');
            $tmp['dep'] = $this->spentRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), null, $agency, 'SUM');
            $tmp['rev'] = $this->paymentRepaymentRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), null, $agency, 'SUM');
            $tmp['loc'] =  $this->paymentRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), null, $agency, 'SUM');
            $tmp['cli'] =  $this->paymentCustomerRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), null, $agency, 'SUM');
            $tmp['fin'] =  $this->paymentFundingRepository->findBoardTreasury(new \DateTime($tab[0]), new \DateTime($tab[1]), null, $agency, 'SUM');
            $tmp['app'] =  $this->supplyRepository->findBoardTreasury($dateD, $dateF, null, $agency, 'COUNT');
            $tmp['date'] = DateHelper::MONTH_UPP_FR[(new \DateTime($tab[0]))->format("F")];
            $datas['facture'][] = $tmp;
        }
        // RESULTAT WIDGET DES NOMBRES
        $datas['widget']['nbrLoca'] = $this->tenantRepository->findCountBoard(null, null, $agency, null);
        $datas['widget']['nbrProp'] = $this->ownerRepository->findCountBoard(null, null, $agency, null);
        $datas['widget']['nbrClie'] = $this->customerRepository->findCountBoard(null, null, $agency, null);
        $datas['widget']['nbrFour'] = $this->providerRepository->findCountBoard(null, null, $agency);

        $datas['widget']['nbrProm'] = $this->promotionRepository->findCountBoard(null, null, $agency, 'COUNT');
        $datas['widget']['nbrLotis'] = $this->subdivisionRepository->findCountBoard(null, null, $agency, 'COUNT');
        $datas['widget']['bien'] =  $this->houseRepository->findCountBoard(null, null, $agency, null, null, null);
        return $datas;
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
            $nbrMois > 1 ? $today->modify('next month') : $today;
            $m[] = $today->format('Y-m-01') . ',' . $today->format('Y-m-t');
        }
        return $m;
    }

    public function chechRequirements($agency){
        if (!$agency) {
            throw new ExceptionApi("Veuillez spécifier l'agence concerné.",
            ['msg' => "Veuillez spécifier l'agence concerné."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }   
}