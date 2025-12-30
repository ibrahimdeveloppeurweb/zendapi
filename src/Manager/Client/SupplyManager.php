<?php

namespace App\Manager\Client;

use App\Entity\Client\Day;
use App\Entity\Client\Deposit;
use App\Entity\Client\OptionWallet;
use App\Entity\Client\Supply;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager; 
use App\Repository\Client\DayRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SupplyManager
{
    private $em;
    /** @var User */
    private $user;
    private $dayRepository;
    private $uploaderManager;
    private $supplyRepository;
    private $treasuryRepository;
    private $ownerRepository;
    private $houseRepository;
    private $depositManager;
    private $withdrawllManager;

    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        UploaderManager $uploaderManager,
        SupplyRepository $supplyRepository,
        TokenStorageInterface $tokenStorage,
        TreasuryRepository $treasuryRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        DepositManager $depositManager,
      

    )
    {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->uploaderManager = $uploaderManager;
        $this->supplyRepository = $supplyRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->depositManager = $depositManager;


        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    { 
        $emetteur = $this->treasuryRepository->findOneByUuid($data->emetteur);
        $recepteur = $this->treasuryRepository->findOneByUuid($data->recepteur);
        $this->checkRequirements($agency, $data, $emetteur);

        $supply = new Supply();
        $supply
            ->setAgency($agency)
            ->setEmetteur($emetteur)
            ->setRecepteur($recepteur)
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        ;
        $supply = $this->add($data, $supply);
        if (isset($data->owner) && $data->owner || isset($data->house) && $data->house) {
            $this->depositManager->create($data, $agency, $supply);
        }
        $this->em->flush();
        return $supply;
    }

    public function import($data, $agency)
    {
        foreach ($data as $item) {
            $emetteur = $this->treasuryRepository->findOneByUuid($item->emetteur);
            $recepteur = $this->treasuryRepository->findOneByUuid($item->recepteur);
            $this->checkRequirements($agency, $data, $emetteur);
            $supply = new Supply();
            $supply
                ->setAgency($agency)
                ->setEmetteur($emetteur)
                ->setRecepteur($recepteur)
            ;
            $supply = $this->add($item, $supply);
        }
        $this->em->flush();
    }

    public function add($data, $supply)
    {
        // Vérification des données nécessaires
        $owner = $this->ownerRepository->findOneByUuid($data->owner); 
        $house = $this->houseRepository->findOneByUuid($data->house); 
        $supply
            ->setOwner($owner)
            ->setHouse($house)
            ->setType(isset($data->type) ? $data->type : null)
            ->setLibelle($data->libelle)
            ->setMode(Supply::MODE[$data->mode])
            ->setSource(isset($data->source)? $data->source : null)
            ->setNumero(isset($data->numero) ? $data->numero : null)
            ->setNumero(isset($data->numero) ? $data->numero : null)
            ->setDescription(isset($data->description) ? $data->description : null)
            ->setMontant($data->montant)
            ->setDate(new \DateTime($data->date))
        ;
     

        $this->em->persist($supply);
        return $supply;
    }

    public function validate($uuid, $agency)
    {   
         /** @var Supply $supply */
        $supply = $this->supplyRepository->findOneByUuid($uuid);
        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $supply->getEmetteur(), 'agency' => $agency]);
        $dayR = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $supply->getRecepteur(), 'agency' => $agency]);

        if ($supply->getEtat() !== Supply::ETAT['VALIDE']) {

            $supply->setEtat(Supply::ETAT['VALIDE']);
            $supply->setDay($day);
            $supply->setDayR($dayR);
            $this->em->persist($supply);

       

            // MISE A JOUR DU PORTEFEUILLE DU PROPRIETAIRE
            $wallet = $supply && $supply->getOwner() && $supply->getOwner()->getWallet() ? $supply->getOwner()->getWallet() : null;

            $deposit = $supply->getDeposit();
            if ($deposit) {
                $deposit
                    ->setDay($day)
                    ->setEtat(Deposit::ETAT["VALIDE"]);
                $this->em->persist($deposit); 
            }
            if($supply->getOwner()){
                if ($wallet) {
                    $montant = $supply ? $supply->getMontant() : 0;
                    $libelle = $supply ? $supply->getLibelle() : null;
                    $house = $supply ? $supply->getHouse(): null;
                    // CREATION D UNE LIGNE D OPTION POUR LE WALLET 
                    $opt = new OptionWallet();
                    $opt
                        ->setWallet($wallet)
                        ->setAgency($agency)
                        ->setCredit($montant)
                        ->setDate(new \DateTime('now'))
                        ->setSoldeOld($wallet->getSolde())
                        ->setType(OptionWallet::TYPE['APPROVISSIONNEMENT'])
                        ->setSoldeNew($wallet->getSolde() + $montant)
                        ->setLibelle($libelle ? $libelle : "Approvisionnement du protefeuille")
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
                    throw new ExceptionApi("Le propriétaire.". $supply->getOwner()->getSearchableTitle(). " n'a pas de portefeuille electronique sur la plateforme", 
                        ['msg' => "Le propriétaire.". $supply->getOwner()->getSearchableTitle(). " n'a pas de portefeuille electronique sur la plateforme"], Response::HTTP_NOT_FOUND);
                }
            }

            $this->em->flush();
            return $supply;
        }else {
            throw new ExceptionApi("Cet approvisionnement a été déja validé.", 
            ["msg" => "Cet approvisionnement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update($data, $supply)
    {
        $supply = $this->supplyRepository->findOneByUuid($supply);
        $supply = $this->add($data, $supply);
        if ($supply->getDeposit()) {
            $this->depositManager->edit($supply->getDeposit()->getUuid(), $data, $supply->getAgency());
        }
        $this->em->persist($supply);
        $this->em->flush();
        return $supply;
    }

    public function delete($supply, $agency)
    {
        if ($supply && $supply->getAgency()->getUuid() === $agency->getUuid()) {
            if ($supply->getDeposit()) {
                $this->depositManager->delete($supply->getDeposit()->getUuid());
            }
            $this->em->remove($supply);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cet approvisionnement.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cet approvisionnement."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function checkRequirements($agency, $data, $emetteur)
    {
        // $check = $this->supplyRepository->findOneBy(['agency' => $agency, 'emetteur' => $emetteur, 'libelle' => $data->libelle]);
        // if ($check) {
        //     throw new ExceptionApi('Un approvisionnement avec cet libelle existe déjà pour cette tresorerie.',
        //         ['msg' => 'Un approvisionnement avec cet libelle existe déjà pour cette tresorerie.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        // }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

}
