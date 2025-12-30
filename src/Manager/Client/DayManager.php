<?php

namespace App\Manager\Client;

use App\Entity\Client\Day;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Entity\Client\PaymentCustomer;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\FundRequestRepository;
use App\Repository\Client\PaymentFundingRepository;
use App\Repository\Client\PaymentCustomerRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DayManager
{
    private $em;
    /** @var User */
    private $user;
    private $dayRepository;
    private $spentRepository;
    private $supplyRepository;
    private $paymentRepository;
    private $treasuryRepository;
    private $fundRequestRepository;
    private $paymentFundingRepository;
    private $paymentCustomerRepository;
    private $paymentRepaymentRepository;
    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        SpentRepository $spentRepository,
        SupplyRepository $supplyRepository,
        TokenStorageInterface $tokenStorage,
        PaymentRepository $paymentRepository,
        TreasuryRepository $treasuryRepository,
        FundRequestRepository $fundRequestRepository,
        PaymentFundingRepository $paymentFundingRepository,
        PaymentCustomerRepository $paymentCustomerRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository
    ) {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->spentRepository = $spentRepository;
        $this->supplyRepository = $supplyRepository;
        $this->paymentRepository = $paymentRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->fundRequestRepository = $fundRequestRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $treasury =  $this->treasuryRepository->findOneByUuid($data->treasury);
        $this->checkRequirements($data, $treasury, $agency);
        $day = new Day();
        $day         
            ->setAgency($agency) 
            ->setTreasury($treasury)    
            ->setSoldeI($data->montant)    
            ->setRecette($data->montant)    
            ->setDepense(0)    
            ->setSoldeF($data->montant) 
            ->setDate(new \DateTime($data->date)) 
        ;
        $this->em->persist($day);
        $this->em->flush();
        return $day;
    }

    public function end($uuid, $agency)
    {
        $day =  $this->dayRepository->findOneByUuid($uuid);
        if ($day && $day->getEtat() !== Day::ETAT['CLOT']) {
            $mtnPayLocDeb = $this->paymentRepository->findBySum($day, $agency, Payment::COMPTE['DEBIT']);
            $mtnPayLocCre = $this->paymentRepository->findBySum($day, $agency, Payment::COMPTE['CREDIT']);
            $mtnRever = $this->paymentRepaymentRepository->findBySum($day, $agency, Payment::COMPTE['DEBIT']);
            $mtnPayCliCre = $this->paymentCustomerRepository->findBySum($day, $agency, PaymentCustomer::COMPTE['CREDIT']);
            $mtnPayCliDeb = $this->paymentCustomerRepository->findBySum($day, $agency, PaymentCustomer::COMPTE['DEBIT']);
            $mtnPF = $this->paymentFundingRepository->findBySum($day, $agency,);
            $mtnSuppEnt = $this->supplyRepository->findBySum($day, $agency, $day->getTreasury(), 'ENTREE');
            $mtnSuppSort = $this->supplyRepository->findBySum($day, $agency, $day->getTreasury(), 'SORTIE');
            $mtnDemd = $this->fundRequestRepository->findBySum($day, $agency);
            $mtnDep = $this->spentRepository->findBySum($day, $agency);
            $entre = ($day->getSoldeI() + $mtnPayLocCre + $mtnPayCliCre + $mtnSuppEnt);
            $sortie = ($mtnDemd + $mtnDep + $mtnPF + $mtnPayLocDeb + $mtnPayCliDeb+ $mtnSuppSort + $mtnRever);
            $soldeF = $entre - $sortie;
    
            $day
                ->setEtat(Day::ETAT['CLOT'])
                ->setEndAt(new \DateTime('now'))
                ->setEndBy($this->user)
                ->setEtat(Day::ETAT['CLOT'])
                ->setDateF(new \DateTime('now'))
                ->setSoldeF($soldeF)   
                ->setRecette($entre)   
                ->setDepense($sortie)   
            ;
            $this->em->persist($day);
            
            $nDay = new Day();
            $nDay
                ->setEtat(Day::ETAT['ACTIF'])
                ->setSoldeI($soldeF)
                ->setTreasury($day->getTreasury())    
                ->setAgency($agency)
                ->setDate(new \DateTime('tomorrow'))
            ;
            $this->em->persist($nDay);
            $this->em->flush();
            return $day;
        }else{
            throw new ExceptionApi("Cette journee a déja ete cloturer.", 
                ["msg" => "Cette journee a déja ete cloturer."]);
        }
    }

    public function checkRequirements($data, $treasury, $agency)
    {
        $check = $this->dayRepository->findBy(['agency' => $agency, 'treasury' => $treasury, 'date'=> new \DateTime($data->date)]);
        if ($check) {
            throw new ExceptionApi("Cette journée existe déjà pour cette trésorerie.", 
                ["msg" => "Cette journée existe déjà pour cette trésorerie."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.", 
                ["msg" => "Vous n'avez pas accès à cette ressource."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
