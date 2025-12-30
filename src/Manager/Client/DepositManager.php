<?php

namespace App\Manager\Client;

use App\Entity\Client\Day;
use App\Entity\Client\Deposit;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionWallet;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\WalletRepository;
use App\Repository\Client\DepositRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionWalletRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DepositManager
{
    private $em;
    private $user;
    private $dayRepository;
    private $ownerRepository;
    private $walletRepository; 
    private $depositRepository;
    private $houseRepository;
    private $treasuryRepository; 
    private $optionWalletRepository; 

    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        OwnerRepository $ownerRepository,
        WalletRepository $walletRepository,
        TokenStorageInterface $tokenStorage,
        HouseRepository $houseRepository,
        DepositRepository $depositRepository,
        TreasuryRepository $treasuryRepository,
        OptionWalletRepository $optionWalletRepository
    ) {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->ownerRepository = $ownerRepository;
        $this->walletRepository = $walletRepository;
        $this->walletRepository = $walletRepository;
        $this->depositRepository = $depositRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->optionWalletRepository = $optionWalletRepository;
        $this->houseRepository = $houseRepository;

        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency, $supply=null)
    {   
        $deposit = new Deposit();
        if ($supply) {
            $deposit->setSupply($supply);
        }
        $deposit = $this->add($deposit, $data, $agency);
        $this->em->flush();
        return $deposit;
    }

    public function edit($uuid, $data, $agency)
    {
        $deposit = $this->depositRepository->findOneByUuid($uuid);
        if (!$deposit) {
            throw new ExceptionApi("Depôt d'argent introuvable.", 
                ['msg' => "Depôt d'argent introuvable."], Response::HTTP_NOT_FOUND);
        }
       
        $deposit = $this->add($deposit, $data, $agency);
        
        $this->em->flush();
        return $deposit;
    }

    public function validate($data, $agency)
    {
        $deposit = $this->depositRepository->findOneByUuid($data->uuid);
        if (!$deposit) 
            throw new ExceptionApi("Depôt d'argent introuvable.", 
                ['msg' => "Depôt d'argent introuvable."], Response::HTTP_NOT_FOUND);
        
        if ($deposit->getEtat() === Deposit::ETAT["VALIDE"]) 
            throw new ExceptionApi("Ce depôt a déjà été validé.", 
                ['msg' => "Ce depôt a déjà été validé."], Response::HTTP_NOT_FOUND);
               
        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $deposit->getTreasury(), 'agency' => $agency]);
        $deposit
            ->setDay($day)
            ->setEtat(Deposit::ETAT["VALIDE"])
        ;
        $this->em->persist($deposit);               


        // MISE A JOUR DU PORTEFEUILLE DU PROPRIETAIRE
        $wallet = $deposit->getOwner() && $deposit->getOwner()->getWallet() ? $deposit->getOwner()->getWallet() : null;
        if ($wallet) {
            $montant = $deposit ? $deposit->getMontant() : 0;
            $libelle = $deposit ? $deposit->getLibelle() : null;
            $house = $deposit ? $deposit->getHouse(): null;
            // CREATION D UNE LIGNE D OPTION POUR LE WALLET 
            $opt = new OptionWallet();
            $opt
                ->setWallet($wallet)
                ->setAgency($agency)
                ->setCredit($montant)
                ->setDate(new \DateTime('now'))
                ->setDateO($deposit->getDate())
                ->setSoldeOld($wallet->getSolde())
                ->setType(OptionWallet::TYPE['DEPOT'])
                ->setSoldeNew($wallet->getSolde() + $montant)
                ->setLibelle($libelle ? $libelle : "Depôt d'argent du protefeuille")
                ->setDeposit($wallet->getDeposit() + $montant)
            ;
            if($house){
                $opt->setHouse($house);
            }
            $this->em->persist($opt);
            $wallet
                ->setSolde($wallet->getSolde() + $montant)
                ->setDeposit($wallet->getDeposit() + $montant)
            ;
            $this->em->persist($wallet);
        } else {
            throw new ExceptionApi("Le propriétaire.". $deposit->getOwner()->getSearchableTitle(). " n'a pas de portefeuille electronique sur la plateforme", 
                ['msg' => "Le propriétaire.". $deposit->getOwner()->getSearchableTitle(). " n'a pas de portefeuille electronique sur la plateforme"], Response::HTTP_NOT_FOUND);
        }
        
        $this->em->flush();
        return $deposit;
    }

    public function delete($uuid)
    {
        $deposit = $this->depositRepository->findOneByUuid($uuid);
        
        if (!$deposit) 
            throw new ExceptionApi("Depôt d'argent introuvable.", 
                ['msg' => "Depôt d'argent introuvable."], Response::HTTP_NOT_FOUND);
        if ($deposit->getEtat() === Deposit::ETAT["VALIDE"]) 
            throw new ExceptionApi("Impossible de supprimer un depôt déjà validé.", 
                ['msg' => "Impossible de supprimer un depôt déjà validé."], Response::HTTP_NOT_FOUND);

        $this->em->remove($deposit);
        $this->em->flush();
    }

    public function add($deposit, $data, $agency)
    {   
      
        // Vérification des données nécessaires
        $owner = $this->ownerRepository->findOneByUuid($data->owner); 
        $house = $this->houseRepository->findOneByUuid($data->house); 
        $data->treasury = isset($data->recepteur) && $data->recepteur ? $data->recepteur :  $data->treasury;
        
        if (!$owner) 
            throw new ExceptionApi("Propriétaire introuvable.", 
                ['msg' => "Propriétaire introuvable."], Response::HTTP_NOT_FOUND);
        
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
      
        if (!$treasury) 
            throw new ExceptionApi("Trésorerie introuvable.", 
                ['msg' => "Trésorerie introuvable."], Response::HTTP_NOT_FOUND);
                
        $deposit
            ->setOwner($owner)
            ->setHouse($house)
            ->setAgency($agency)
            ->setMode($data->mode)
            ->setTreasury($treasury)
            ->setMontant($data->montant)
            ->setLibelle($data->libelle)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(Deposit::EFFECTUE[$data->effectue])
            ->setSource(isset($data->source) && $data->source ? $data->source : null)
            ->setNumero(isset($data->numero) && $data->numero ? $data->numero : null)
            ->setTiers(isset($data->tiers) && $data->tiers ? $data->tiers : $owner->getNom());
            
            $this->em->persist($deposit);
        return $deposit;
    }
}
