<?php

namespace App\Manager\Client;

use App\Entity\Client\Day;
use App\Exception\ExceptionApi;
use App\Entity\Client\Withdrawll;
use App\Entity\Client\OptionWallet;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\WalletRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Client\OptionWalletRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class WithdrawllManager
{
    private $em;
    private $user;
    private $withdrawllRepository;
    private $walletRepository; 
    private $houseRepository; 
    private $optionWalletRepository; 
    private $treasuryRepository; 
    private $ownerRepository;
    private $dayRepository;

    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        OwnerRepository $ownerRepository,
        WalletRepository $walletRepository,
        HouseRepository $houseRepository,
        TokenStorageInterface $tokenStorage,
        TreasuryRepository $treasuryRepository,
        WithdrawllRepository $withdrawllRepository,
        OptionWalletRepository $optionWalletRepository
    ) {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->walletRepository = $walletRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->withdrawllRepository = $withdrawllRepository;
        $this->optionWalletRepository = $optionWalletRepository;

        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency, $spent= null)
    {   
        $withdrawll = new Withdrawll();
        if ($spent) {
            $withdrawll->setSpent($spent);
        }
        $withdrawll = $this->add($withdrawll, $data, $agency);
        $this->em->flush();
        return $withdrawll;
    }

    public function edit($uuid, $data, $agency)
    {
        $withdrawll = $this->withdrawllRepository->findOneByUuid($uuid);
        if (!$withdrawll) {
            throw new ExceptionApi("Retrait d'argent introuvable.", 
                ['msg' => "Retrait d'argent introuvable."], Response::HTTP_NOT_FOUND);
        }
        $withdrawll = $this->add($withdrawll, $data, $agency);
        $this->em->flush();
        return $withdrawll;
    }

    public function validate($data, $agency)
    {
        $withdrawll = $this->withdrawllRepository->findOneByUuid($data->uuid);
        if (!$withdrawll) 
            throw new ExceptionApi("Retrait d'argent introuvable.", 
                ['msg' => "Retrait d'argent introuvable."], Response::HTTP_NOT_FOUND);
        
        if ($withdrawll->getEtat() === Withdrawll::ETAT["VALIDE"]) 
            throw new ExceptionApi("Ce retrait a déjà été validé.", 
                ['msg' => "Ce retrait a déjà été validé."], Response::HTTP_NOT_FOUND);
               
        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $withdrawll->getTreasury(), 'agency' => $agency]);
        $withdrawll
            ->setDay($day)
            ->setEtat(Withdrawll::ETAT["VALIDE"])
        ;
        $this->em->persist($withdrawll);               

        // MISE A JOUR DU PORTEFEUILLE DU PROPRIETAIRE
        $wallet = $withdrawll->getOwner() && $withdrawll->getOwner()->getWallet() ? $withdrawll->getOwner()->getWallet() : null;
        if ($wallet) {
            $montant = $withdrawll ? $withdrawll->getMontant() : 0;
            $libelle = $withdrawll ? $withdrawll->getLibelle() : null;
            $house = $withdrawll ? $withdrawll->getHouse(): null;

            // CREATION D UNE LIGNE D OPTION POUR LE WALLET 
            $opt = new OptionWallet();
            $opt
                ->setWallet($wallet)
                ->setAgency($agency)
                ->setDebit($montant)
                ->setDate(new \DateTime('now'))
                ->setDateO($withdrawll->getDate())
                ->setSoldeOld($wallet->getSolde())
                ->setType(OptionWallet::TYPE['RETRAIT'])
                ->setSoldeNew($wallet->getSolde() - $montant)
                ->setLibelle($libelle ? $libelle : "Retrait d'argent du portefeuille")
                ->setWithdrawll($wallet->getWithdrawll() + $montant)
            ;
            if($house){
                $opt->setHouse($house);
            }
            $this->em->persist($opt);
            $wallet
                ->setSolde($wallet->getSolde() - $montant)
                ->setWithdrawll($wallet->getWithdrawll() + $montant)
            ;
            $this->em->persist($wallet);
        } else {
            throw new ExceptionApi("Le propriétaire.". $withdrawll->getOwner()->getSearchableTitle(). " n'a pas de portefeuille electronique sur la plateforme", 
                ['msg' => "Le propriétaire.". $withdrawll->getOwner()->getSearchableTitle(). " n'a pas de portefeuille electronique sur la plateforme"], Response::HTTP_NOT_FOUND);
        }
        
        $this->em->flush();
        return $withdrawll;
    }

    public function delete($uuid)
    {
        $withdrawll = $this->withdrawllRepository->findOneByUuid($uuid);
       
        if (!$withdrawll) 
            throw new ExceptionApi("Retrait d'argent introuvable.", 
                ['msg' => "Retrait d'argent introuvable."], Response::HTTP_NOT_FOUND);
        // if ($withdrawll->getEtat() === Withdrawll::ETAT["VALIDE"]) 
        //     throw new ExceptionApi("Impossible de supprimer un retrait déjà validé.", 
        //         ['msg' => "Impossible de supprimer un retrait déjà validé."], Response::HTTP_NOT_FOUND);

        $montant = $withdrawll->getMontant();
        $owner = $withdrawll->getOwner();
        $wallet = $owner ? $owner->getWallet() : null;

        if ($wallet) {
            $newSolde = $wallet->getSolde() + $montant;
            $optWallet = new OptionWallet();
            $optWallet
                ->setTreasury($withdrawll->getTreasury())
                ->setAgency($withdrawll->getAgency())
                ->setWallet($wallet)
                ->setSpent($montant)
                ->setCredit($montant)
                ->setSoldeOld($wallet->getSolde())
                ->setSoldeNew($newSolde)
                ->setType(OptionWallet::TYPE['DEPENSE'])
                ->setDate(new \DateTime('now'))
                ->setDateO(new \DateTime('now'))
                ->setLibelle("Annulation dépense")
            ;

            $this->em->persist($optWallet);
            $wallet->setSolde($newSolde);
            $this->em->persist($wallet);
        }

        $this->em->remove($withdrawll);
        $this->em->flush();
    }

    public function add($withdrawll, $data, $agency)
    {
        // Vérification des données nécessaires
        $owner = $this->ownerRepository->findOneByUuid($data->owner);
        $house = $this->houseRepository->findOneByUuid($data->house);  
        if (!$owner) 
            throw new ExceptionApi("Propriétaire introuvable.", 
                ['msg' => "Propriétaire introuvable."], Response::HTTP_NOT_FOUND);

        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        if (!$treasury) 
            throw new ExceptionApi("Trésorerie introuvable.", 
                ['msg' => "Trésorerie introuvable."], Response::HTTP_NOT_FOUND);
        $withdrawll
            ->setOwner($owner)
            ->setHouse($house)
            ->setAgency($agency)
            ->setMode($data->mode)
            ->setTreasury($treasury)
            ->setMontant($data->montant)
            ->setLibelle($data->libelle)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(Withdrawll::EFFECTUE[$data->effectue])
            ->setSource(isset($data->source) && $data->source ? $data->source : null)
            ->setNumero(isset($data->numero) && $data->numero ? $data->numero : null)
            ->setTiers(isset($data->tiers) && $data->tiers ? $data->tiers : $owner->getNom());

        $this->em->persist($withdrawll);
        return $withdrawll;
    }
}
