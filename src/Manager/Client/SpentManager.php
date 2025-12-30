<?php

namespace App\Manager\Client;

use App\Entity\Client\Day;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Spent;
use App\Exception\ExceptionApi;
use App\Entity\Client\Treasury;
use App\Entity\Client\OptionSpent;
use App\Entity\Client\OptionWallet;
use App\Entity\Client\Withdrawll;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\DayRepository;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionSpentRepository;
use App\Repository\Client\OwnerRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SpentManager
{
    private $em;
    /** @var User */
    private $user;
    private $dayRepository;
    private $fileRepository;
    private $spentRepository;
    private $houseRepository;
    private $uploaderManager;
    private $treasuryRepository;
    private $optionSpentRepository;
    private $ownerRepository;
    private $withdrawllManager;
    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        FileRepository $fileRepository,
        HouseRepository $houseRepository,
        SpentRepository $spentRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        TreasuryRepository $treasuryRepository,
        OptionSpentRepository $optionSpentRepository,
        OwnerRepository $ownerRepository,
        WithdrawllManager $withdrawllManager

    )
    {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->fileRepository = $fileRepository;
        $this->houseRepository = $houseRepository;
        $this->uploaderManager = $uploaderManager;
        $this->spentRepository = $spentRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->optionSpentRepository = $optionSpentRepository;
        $this->ownerRepository = $ownerRepository;
        $this->withdrawllManager = $withdrawllManager;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter une dépense
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Spent
     */
    public function create(object $data, Agency $agency): Spent
    {
        $this->checkRequirements($agency, $data, null, false);
        $spent = new Spent();
        $spent->setFolderUuid((isset($data->folderUuid) && TypeVariable::is_not_null($data->folderUuid)) ? $data->folderUuid : null);
        $this->add($data, $spent, $agency);
        foreach ($data->options as $item) {
            $option = new OptionSpent();
            $this->addOptions($item, $option, $spent, $agency);
        }
        $this->em->persist($spent);
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $data->montant = $data->montantHt;
            $data->libelle = $data->motif;
            $this->withdrawllManager->create($data, $agency, $spent);
        }
       

        $this->upload($data, $spent);
        
        $this->em->flush();
        return $spent;
    }

    /**
     * valider une dépense
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function validate(string $uuid, Agency $agency): Spent
    {
        /** @var Spent $spent */
        $spent = $this->spentRepository->findOneByUuid($uuid);
        if(!$spent) {
            throw new ExceptionApi("La dépense est introuvable.", 
                ["msg" => "La dépense est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $spent->getTreasury(), 'agency' => $agency]);
        if($spent->getEtat() === Spent::ETAT['VALIDE']) {
            throw new ExceptionApi("Cette depense a été déja validé.", 
            ["msg" => "Cette depense a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $spent
            ->setEtat(Spent::ETAT['VALIDE'])
            ->setStatus(Spent::STATUS['CONFIRMER'])
            ->setDay($day)
        ;
        $spent;
        $this->em->persist($spent);
        if ($spent->getType() === Spent::TYPE["PROPRIETAIRE"]) {
            $withdrawll = $spent->getWithdrawll();
            if ($withdrawll) {
                $withdrawll
                    ->setDay($day)
                    ->setEtat(Withdrawll::ETAT["VALIDE"]);
             $this->em->persist($withdrawll); 
            }
            // MISE A JOUR DU PORTEFEUILLE DU PROPRIETAIRE
            $wallet = $spent->getOwner() && $spent->getOwner()->getWallet() ? $spent->getOwner()->getWallet() : null;
            
            if ($spent->getOwner() && $wallet) {
                $montant = $spent ? $spent->getMontant() : 0;
                $libelle = $spent ? $spent->getMotif() : null;
                $house = $spent ? $spent->getHouse(): null;
    
                // CREATION D UNE LIGNE D OPTION POUR LE WALLET 
                $opt = new OptionWallet();
                $opt
                    ->setWallet($wallet)
                    ->setAgency($agency)
                    ->setDebit($montant)
                    ->setDate(new \DateTime('now'))
                    ->setSoldeOld($wallet->getSolde())
                    ->setType(OptionWallet::TYPE['DEPENSE'])
                    ->setSoldeNew($wallet->getSolde() - $montant)
                    ->setLibelle($libelle ? $libelle : "Retrait d'argent du protefeuille")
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
            }
        }
        $this->em->flush();
        return $spent;
    }

    /**
     * Modifier une dépense
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Spent
     */
    public function update(object $data, string $uuid, Agency $agency): Spent
    {
        /** @var Spent $spent */
        $spent = $this->spentRepository->findOneByUuid($uuid);
        if(!$spent) {
            throw new ExceptionApi("La dépense est introuvable.", 
                ["msg" => "La dépense est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $folderUuid = $spent->getFolder() ? $spent->getFolder()->getUuid() : null;
        $this->add($data, $spent, $agency);
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $data->montant = $data->montantHt;
            $data->libelle = $data->motif;
            $this->withdrawllManager->edit($spent->getWithdrawll()->getUuid() , $data, $agency);
        }

        foreach ($spent->getOptions() as $key => $value) {
            $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
            if ($uuidO !== null) {
                if (!in_array($value->getUuid(), $uuidO)) {
                    $this->em->remove($value);
                }
            } else { $this->em->remove($value); }
        }
        foreach ($data->options as $item) {
            /** @var OptionSpent $check */
            $check = $this->optionSpentRepository->findOneByUuid($item->uuid);
            $option = ($check !== null) ? $check : new OptionSpent();
            $this->addOptions($item, $option, $spent, $agency);
        }

        $this->upload($data, $spent);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du paiement
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du paiement
                $this->deleteFolder($spent, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au paiement
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $spent->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($spent);
        $this->em->flush();
        return $spent;
    }

    /**
     * Upload d'image
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files) && $data->files) {
            if(count($data->files) === 0 ){
                if($entity->getPhoto()){
                    $src = $entity->getPhoto()->getSrc();
                    $entity->setPhoto(null);
                    $file = $this->fileRepository->findOneBySrc($src);
                    $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
                    if (file_exists($path)) 
                    @unlink($path);
                    $this->em->remove($file);
                }
            }
        }
        if (isset($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Supprimer une dépense
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
      
        /** @var Spent $spent */
        $spent = $this->spentRepository->findOneByUuid($uuid);
        if(!$spent) {
            throw new ExceptionApi("La dépense est introuvable.", 
                ["msg" => "La dépense est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($spent && $spent->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette depense.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette depense."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($spent->getWithdrawll()) {
            $this->withdrawllManager->delete($spent->getWithdrawll()->getUuid());
        }
        $this->em->remove($spent);
        $this->em->flush();
    }

    /**
     * Supprimer un fichier
     * @param Spent $spent
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Spent $spent, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $spent->setFolder(null);
        } else {
            $spent->setFolderUuid($folderUuid);
        }
    }

    /**
     * Fonction Add
     * @param object $data
     * @param Spent $spent
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, Spent $spent, Agency $agency)
    {
        /** @var Treasury $treasury */
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        $house = $this->houseRepository->findOneByUuid($data->house);
        $owner = $this->ownerRepository->findOneByUuid($data->owner); 
        $spent
            ->setType(Spent::TYPE[$data->type])
            ->setTreasury($treasury)
            ->setHouse($house)
            ->setOwner($owner)
            ->setAgency($agency) 
            ->setMotif($data->motif)    
            ->setPriorite(Spent::PRIORITE[$data->priorite])    
            ->setDescription($data->description)    
            ->setDate(new \DateTime($data->date))    
            ->setMontant($data->montant)     
            ->setMontantHt($data->montantHt)     
            ->setMontantTva($data->montantTva)     
            ->setMontantRemise($data->montantRemise)
            ->setReceiver(isset($data->receiver) ? $data->receiver : null)
        ;
        $this->em->persist($spent);
    }

    /**
     * Fonction Add des options
     * @param object $item
     * @param OptionSpent $option
     * @param Spent $spent
     * @param Agency $agency
     * @return void
     */
    public function addOptions(object $item, OptionSpent $option, Spent $spent, Agency $agency)
    {
        /** @var OptionSpent $option */
        $option
            ->setAgency($agency)
            ->setSpent($spent)
            ->setLibelle($item->libelle)
            ->setQte($item->qte)
            ->setTva($item->tva)
            ->setRemise($item->remise)
            ->setPrix($item->prix)
            ->setTotal($item->total)
        ;
        $this->em->persist($option);
    }

    public function checkRequirements(Agency $agency, object $data, $treasury, $verif)
    {
        if ($verif) {
            if ($treasury->getStatus() === Spent::STATUS['CONFIRMER']) {
                throw new ExceptionApi("Cette depense a déjà ete confirmer.",
                    ['msg' => "Cette depense a déjà ete confirmer."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (empty($data->options)) {
                throw new ExceptionApi("Veuillez selectionné au moins une depense pour effectué une confirmation.",
                    ['msg' => "Veuillez selectionné au moins une depense pour effectué une confirmation."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if (!$verif) {
            /** @var Treasury $treasury */
            $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
            if(!$treasury) {
                throw new ExceptionApi("La trésorerie est introuvable.", 
                    ["msg" => "La trésorerie est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type === 'PROPRIETAIRE') {
                /** @var House $house */
                $house = $this->houseRepository->findOneByUuid($data->house);
                if(!$house) {
                    throw new ExceptionApi("Le bien est introuvable.", 
                        ["msg" => "La bien est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
            if ($agency !== $this->user->getAgency()) {
                throw new ExceptionApi("Vous n'avez pas accès à cette ressource.", 
                    ["msg" => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (!empty($data->options)) {
                foreach ($data->options as $value) {
                    if (!$value->libelle || $value->prix <= 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                        throw new ExceptionApi("Vous devez obligatoirement définir des libellés et des montants pour vos options de depenses.", 
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de depenses."],
                            Response::HTTP_UNPROCESSABLE_ENTITY);
                    }
                }
            }
        }
    }
}
