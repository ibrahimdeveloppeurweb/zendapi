<?php

namespace App\Manager\Client;

use App\Utils\TypeVariable; 
use App\Entity\Admin\Agency; 
use App\Entity\Client\Wallet;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionWallet; 
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\WalletRepository; 
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionWalletRepository;

class WalletManager
{
    private $em;
    private $ownerRepository;
    private $houseRepository;
    private $walletRepository;
    private $optionRepository;
    public function __construct(
        EntityManagerInterface $em,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        WalletRepository $walletRepository,
        OptionWalletRepository $optionRepository
    ) {
        $this->em = $em;
        $this->houseRepository = $houseRepository; 
        $this->ownerRepository = $ownerRepository; 
        $this->walletRepository = $walletRepository; 
        $this->optionRepository = $optionRepository; 
    }

    /**
    * Configuration du portefeuille
    * @param object $data
    * @param Agency $agency
    * @throws ExceptionApi
    * @return any
    */
    public function config(object $data, Agency $agency)
    {
        $wallet = $agency->getWallet();
        if (!$wallet) {
            $wallet = new Wallet();
            $wallet
                ->setSolde(0)
                ->setAgency($agency)
                ->setType(Wallet::TYPE['AGENCY']);
            $this->em->persist($wallet);
        } 
        

        // initialisation des commissions de l'agence 
        $optC = new OptionWallet();
        $optC
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->commission)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['COMMISION_LOYER'])
            ->setLibelle("Commission de depart du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->commission)
            ->setCommission($wallet->getCommission() + $data->commission)
        ;
        $this->em->persist($optC);
        $wallet
            ->setSolde($wallet->getSolde() + $data->commission)
            ->setCommission($wallet->getCommission() + $data->commission)
        ;
        $this->em->persist($wallet);

        // initialisation de la caution
        $optCa = new OptionWallet();
        $optCa
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->caution)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['CAUTION'])
            ->setLibelle("Caution de depart du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->caution)
            ->setCaution($wallet->getCaution() + $data->caution)
        ;
        $this->em->persist($optCa);
        $wallet
            ->setSolde($wallet->getSolde() + $data->caution)
            ->setCaution($wallet->getCaution() + $data->caution)
        ;

        // initialisation de la tva
        $optTv = new OptionWallet();
        $optTv
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setDebit($data->tva)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['TVA_COMMISSION'])
            ->setLibelle("Impot sur commission de depart du portefeuille")
            ->setSoldeNew($wallet->getSolde() - $data->tva)
            ->setImpotCommission($wallet->getImpotCommission() + $data->tva)
        ;
        $this->em->persist($optTv);
        $wallet
            ->setSolde($wallet->getSolde() - $data->tva)
            ->setImpotCommission($wallet->getImpotCommission() + $data->tva)
        ;
    
        // initialisation des depenses
        $optD = new OptionWallet();
        $optD
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setDebit($data->depense)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['DEPENSE'])
            ->setLibelle("Dépense de départ du portefeuille")
            ->setSoldeNew($wallet->getSolde() - $data->depense)
            ->setSpent($wallet->getSpent() + $data->depense)
        ;
        $this->em->persist($optD);
        $wallet
            ->setSolde($wallet->getSolde() - $data->depense)
            ->setSpent($wallet->getSpent() + $data->depense)
        ;
        $this->em->persist($wallet);
    
        // initialisation de la  cie
        $optCi = new OptionWallet();
        $optCi
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->cie)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['CIE_SODECI'])
            ->setLibelle("Frais CIE SODECI de dépqrt du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->cie)
            ->setCieSodeci($wallet->getCieSodeci() + $data->cie)
        ;
        $this->em->persist($optCi);
        $wallet
            ->setSolde($wallet->getSolde() + $data->cie)
            ->setCieSodeci($wallet->getCieSodeci() + $data->cie)
        ;
        $this->em->persist($wallet);

        // initialisation des  Frais Assurances
        $optAs = new OptionWallet();
        $optAs

            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->fraisA)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['FRAIS_ASSURANCE'])
            ->setLibelle("Frais d'assurance de départ du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->fraisA)
            ->setFraisAssurance($wallet->getFraisAssurance() + $data->fraisA)
        ;
        $this->em->persist($optAs);
        $wallet
            ->setSolde($wallet->getSolde() + $data->fraisA)
            ->setFraisAssurance($wallet->getFraisAssurance() + $data->fraisA)
        ;
        $this->em->persist($wallet);

        // initialisation des  HONORAIRE
        $optH = new OptionWallet();
        $optH
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->honoraire)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['HONORAIRE'])
            ->setLibelle("Honoraire de départ du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->honoraire)
            ->setHonoraire($wallet->getHonoraire() + $data->honoraire)
        ;
        $this->em->persist($optH);
        $wallet
            ->setSolde($wallet->getSolde() + $data->honoraire)
            ->setHonoraire($wallet->getHonoraire() + $data->honoraire)
        ;
        $this->em->persist($wallet);
    
        // initialisation des frais Dossier
        $optFr = new OptionWallet();
        $optFr
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->frais)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['FRAIS_DOSSIER'])
            ->setLibelle("Frais de dossier de location de départ")
            ->setSoldeNew($wallet->getSolde() + $data->frais)
            ->setFraisDossierLocation($wallet->getFraisDossierLocation() + $data->frais)
        ;
        $this->em->persist($optFr);
        $wallet
            ->setSolde($wallet->getSolde() + $data->frais)
            ->setFraisDossierLocation($wallet->getFraisDossierLocation() + $data->frais)
        ;
        $this->em->persist($wallet);
 
        // initialisation des  droits
        $optDs = new OptionWallet();
        $optDs
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->droit)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['DROITS_ENREGISTREMENT'])
            ->setLibelle("Droits d'enregistrement de départ du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->droit)
            ->setDroitEnregistrement($wallet->getDroitEnregistrement() + $data->droit)
        ;
        $this->em->persist($optDs);
        $wallet
            ->setSolde($wallet->getSolde() + $data->droit)
            ->setDroitEnregistrement($wallet->getDroitEnregistrement() + $data->droit)
        ;
    
        // initialisation des  timbres
        $optT = new OptionWallet();
        $optT
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->timbres)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['TIMBRE'])
            ->setLibelle("Montant Timbre de départ du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->timbres)
            ->setTimbre($wallet->getTimbre() + $data->timbres)
        ;
        $this->em->persist($optT);
        $wallet
            ->setSolde($wallet->getSolde() + $data->timbres)
            ->setTimbre($wallet->getTimbre() + $data->timbres)
        ;
        $this->em->persist($wallet);
 
        // initialisation autres
        $optAu = new OptionWallet();
        $optAu
            ->setWallet($wallet)
            ->setAgency($agency)
            ->setCredit($data->autres)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde())
            ->setType(OptionWallet::TYPE['AUTRE'])
            ->setLibelle("Autre Montant de départ du portefeuille")
            ->setSoldeNew($wallet->getSolde() + $data->autres)
            ->setAutre($wallet->getAutre() + $data->autres)
        ;
        $this->em->persist($optAu);
        $wallet
            ->setSolde($wallet->getSolde() + $data->autres)
            ->setAutre($wallet->getAutre() + $data->autres)
        ;
        $this->em->persist($optAu);
 
        $current = $agency->getCurrentUpdate();
        $current
            ->setIsUpdate(true)
            ->setDateU(new \DateTime('now'));
        $this->em->persist($current);

        $this->em->flush();
        return $agency;
    }

    /**
    * Configuration du portefeuille
    * @param object $data
    * @param Agency $agency
    * @throws ExceptionApi
    * @return any
    */
    public function items(object $data, Agency $agency)
    {
        $datas = [];
        $owner = $this->ownerRepository->findOneByUuid($data->owner);
        $house = TypeVariable::is_not_null($data->house) ? $this->houseRepository->findOneByUuid($data->house) : null;
        $wallet = $owner && $owner->getWallet() ? $owner->getWallet() : null;
        if($wallet){
            $datas = $this->optionRepository->findFilter($wallet, $agency, $data, null, $house);
        }else {
            if (!$wallet) {
                throw new ExceptionApi("Le propriétaire n'a pas de portefeuille electronique.",
                    ['msg' => "Le propriétaire n'a pas de portefeuille electronique."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        return $datas;
    }
}