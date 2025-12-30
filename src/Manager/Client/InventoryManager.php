<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Entity\Extra\Folder;
use App\Entity\Client\Piece;
use App\Entity\Client\Tenant;
use App\Mailing\TenantMailing;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\Equipment;
use App\Entity\Client\Inventory;
use App\Entity\Client\OptionInventory;
use App\Manager\Extra\UploaderBaseManager;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Extra\FolderRepository;
use App\Repository\Client\PieceRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\EquipmentRepository;
use App\Repository\Client\InventoryRepository;
use App\Repository\Client\OptionInventoryRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class InventoryManager
{
    private $em;
    /** @var User */
    private $user;
    private $tenantMailing;
    public $tenantSms;
    private $fileRepository;
    private $uploaderManager;
    private $pieceRepository;
    private $folderRepository;
    private $tenantRepository;
    private $optionRepository;
    private $contractRepository;
    private $inventoryRepository;
    private $equipmentRepository;
    private $uploaderBaseManager;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        FileRepository $fileRepository,
        PieceRepository $pieceRepository,
        UploaderManager $uploaderManager,
        FolderRepository $folderRepository,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        ContractRepository $contractRepository,
        UploaderBaseManager $uploaderBaseManager,
        EquipmentRepository $equipmentRepository,
        InventoryRepository $inventoryRepository,
        OptionInventoryRepository $optionRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->fileRepository = $fileRepository;
        $this->pieceRepository = $pieceRepository;
        $this->uploaderManager = $uploaderManager;
        $this->optionRepository = $optionRepository;
        $this->folderRepository = $folderRepository;
        $this->tenantRepository = $tenantRepository;
        $this->contractRepository = $contractRepository;
        $this->uploaderBaseManager = $uploaderBaseManager;
        $this->equipmentRepository = $equipmentRepository;
        $this->inventoryRepository = $inventoryRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un etat des lieux
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Inventory
     */
    public function create(object $data, Agency $agency): Inventory
    {
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        $check = $this->inventoryRepository->findOneBy(["contract" => $contract, "type" => $data->type, "agency" => $agency]);
        $this->checkRequirementsTwo($contract, $data, $agency);
        
        $inventory = new Inventory();
        $inventory
            ->setFolderUuid($data->folderUuid)
            ->setAgency($agency)
            ->setContract($contract);
        $this->add($data, $inventory, $agency);
       
        $this->em->flush();
        // foreach ($data->pieces as $item) {
        //     foreach ($item->options as $key) {
        //     }
        // }
        return $inventory;
    }

    /**
     * Sauvegarde des pieces un etat des lieux
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     */
    public function createByPiece(object $data, Agency $agency)
    {
        /** @var Contract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        /** @var Inventory $check */
        $check = $this->inventoryRepository->findOneBy(["contract" => $contract, "type" => $data->type, "agency" => $agency]);
        $this->checkRequirementsTwo($contract, $data, $agency);

        $inventory = $check ? $check : new Inventory();
        $inventory
            ->setFolderUuid($data->folderUuid)
            ->setAgency($agency)
            ->setContract($contract)
            ->setObservation($data->observation)
            ->setType(Inventory::TYPE[$data->type])
            ->setEtat(Inventory::ETAT['ATTENTE'])
            ->setDate(new \DateTime($data->date));
        $this->em->persist($inventory);
        $pieceR = null;
        foreach ($data->pieces as $item) {
            /** @var Piece $pieceExist */
            $pieceExist = $this->pieceRepository->findOneByUuid($item->uuid);
            $piece = $pieceExist ? $pieceExist : new Piece();
            $piece
                ->setAgency($agency)
                ->setInventory($inventory)
                ->setLibelle($item->libelle);
            $this->em->persist($piece);

            foreach ($item->options as $row) {
                /** @var Equipment $equipment */
                $equipment = $this->equipmentRepository->findOneByUuid($row->equipment);
                if (!$equipment) {
                    throw new ExceptionApi('L\'équipement est introuvable.', 
                        ['msg' => 'L\'équipement est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                /** @var OptionInventory $optionExist */
                $optionExist = $this->optionRepository->findOneByUuid($row->uuid);
                $option = $optionExist ? $optionExist : new OptionInventory();
                $option
                    ->setAgency($agency)
                    ->setPiece($piece)
                    ->setEquipment($equipment)
                    ->setEtat(OptionInventory::ETAT[$row->etat])
                    ->setDescription($row->description);
                $this->em->persist($option);
                $piece->addOption($option);
            }
            $pieceR = $piece;
        }
        // $this->em->flush();

        $data = [];
        $data['id'] = $inventory->getId();    
        $data['uuid'] = $inventory->getUuid();    
        $data['piece'] = $piece;    
        return $data;
    }

    /**
     * Modiifier un etat des lieux
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Inventory
     */
    public function update(object $data, string $uuid, Agency $agency): Inventory
    {
        /** @var Inventory $inventory */
        $inventory = $this->inventoryRepository->findOneByUuid($uuid);
        if (!$inventory) {
            throw new ExceptionApi('L\'état des lieux est introuvable.', 
                ['msg' => 'L\'état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $folderUuid = $inventory->getFolder() ? $inventory->getFolder()->getUuid() : null;
        // dd($data->pieces, 'Je suis la...');
        $this->add($data, $inventory, $agency);
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier de l'etat des lieux
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier de l'etat des lieux
                $this->deleteFolder($inventory, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier de l'etat des lieux
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $inventory->setFolderUuid($data->folderUuid);
                }
            }
        }

        $this->em->persist($inventory);
        $this->em->flush();

        return $inventory;
    }

    /**
     * Supprimer des documents
     * @param Inventory $inventory
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Inventory $inventory, object $data, string $folderUuid): void
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $inventory->setFolder(null);
        } else {
            $inventory->setFolderUuid($folderUuid);
        }
    }

    /**
     * Valider un etat des lieux
     * @param string $uuid
     * @throws ExceptionApi
     * @return Inventory
     */
    public function validate( $data): array
    {

        $row = [];
        foreach ($data->checkedAll as  $item) {            
               /** @var Inventory $inventory */
        $inventory = $this->inventoryRepository->findOneByUuid($item->uuid);
        if (!$inventory) {
            throw new ExceptionApi('Cet état des lieux est introuvable.', 
                ['msg' => 'Cet état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($inventory->getEtat() === Inventory::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet état des lieux a été déja validé.",
                ["msg" => "Cet état des lieux a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $inventory->setEtat(Inventory::ETAT['VALIDE']);
         
            $this->em->persist($inventory);
            $row[] = $inventory;
        }
     
        $this->em->flush();
        //Envoi d'SMS et MAIL
        foreach ($row as $inventory) {
            // $this->tenantMailing->inventory($inventory);
           // $this->tenantSms->inventory($inventory);
        }
       
        return $row;
    }

    /**
     * Supprimer un etat des lieux
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var Inventory $inventory */
        $inventory = $this->inventoryRepository->findOneByUuid($uuid);
        if (!$inventory) {
            throw new ExceptionApi('Cet état des lieux est introuvable.', 
                ['msg' => 'Cet état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->remove($inventory);
        $this->em->flush();
    }

    /**
     * Fonction Add
     * @param object $data
     * @param Inventory $inventory
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, Inventory $inventory, Agency $agency)
    {
       
        $inventory
            ->setObservation($data->observation)
            ->setType(Inventory::TYPE[$data->type])
            ->setEtat(Inventory::ETAT['ATTENTE'])
            ->setDate(new \DateTime($data->date));
        $this->em->persist($inventory);

        //Verifier les pieces supprimées
        foreach ($inventory->getPieces() as $key => $value) {
            $uuidP[] = !empty($data->pieces[$key]->uuid) ? $data->pieces[$key]->uuid : null;
            if ($uuidP !== null) {
                if (!in_array($value->getUuid(), $uuidP)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }
        foreach ($data->pieces as $item) {
            /** @var Piece $pieceExist */
            $pieceExist = $this->pieceRepository->findOneByUuid($item->uuid);
            $piece = $pieceExist ? $pieceExist : new Piece();
            $piece
                ->setAgency($agency)
                ->setInventory($inventory)
                ->setLibelle($item->libelle);
            $this->em->persist($piece);
            $inventory->addPiece($piece);

            //Verifier les options supprimées
            foreach ($piece->getOptions() as $key => $val) {
                $uuidO[] = !empty($item->options[$key]->uuid) ? $item->options[$key]->uuid : null;
                if ($uuidO !== null) {
                    if (!in_array($val->getUuid(), $uuidO)) {
                        $this->em->remove($val);
                    }
                } else {
                    $this->em->remove($val);
                }
            }
            foreach ($item->options as $row) {
                /** @var Equipment $equipment */
                $equipment = $this->equipmentRepository->findOneByUuid($row->equipment);
                if (!$equipment) {
                    throw new ExceptionApi('L\'équipement est introuvable.', 
                        ['msg' => 'L\'équipement est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                /** @var OptionInventory $optionExist */
                $optionExist = $this->optionRepository->findOneByUuid($row->uuid);
                $option = $optionExist ? $optionExist : new OptionInventory();
                $option
                    ->setAgency($agency)
                    ->setPiece($piece)
                    ->setEquipment($equipment)
                    ->setEtat(OptionInventory::ETAT[$row->etat])
                    ->setDescription($row->description);
                $this->em->persist($option);
                $piece->addOption($option);

                if (isset($row->files) && $row->files) {
                    foreach ($row->files as $item) {
                        $this->uploaderBaseManager->create($item, $option);
                        //enregistrement du logo
                        $maxsize = 10048576;
                        $extensions_valides = array("image/jpeg", "image/gif", "image/png", "image/jpg", "application/pdf");
                        if (isset($_FILES['photo']) and $_FILES['photo']['name'] != "") {
                            if ($_FILES['photo']['size'] <= $maxsize or in_array($_FILES['photo']['type'], $extensions_valides)) {
                                $extensions_valides = array("image/jpeg", "image/gif", "image/png", "image/jpg", "application/pdf");
                                $filename = $_FILES['photo']['name'];
                                $extension = pathinfo($filename, PATHINFO_EXTENSION);
                                $photo = new Image();
                                $photo->setTempFile($request->files);
                                $photo->setAlt($filename);
                                $photo->setUrl($extension);
                                $photo->setUser($user);
                                $em->persist($photo);
                                $photoDir = $this->container->getParameter('kernel.root_dir') . '/../web/uploads/avatars/' . basename($user->getId() . '.' . $extension);
                                move_uploaded_file($_FILES['photo']['tmp_name'], $photoDir);
                            } else {
                                $result['message'] = "Fichier invalide";
                                $result['code'] = 2;
                                return new Response(json_encode($result));
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * @param object $data
     * @throws ExceptionApi
     * @return Inventory
     */
    public function signed(object $data)
    {
        /** @var Inventory $inventory */
        $inventory = $this->inventoryRepository->findOneByUuid($data->inventory);
        if (!$inventory) {
            throw new ExceptionApi('Cet état des lieux est introuvable.', 
                ['msg' => 'Cet état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $signed = $this->folderRepository->findOneByUuid($data->folderUuid);
        $oldPath = [];
        foreach ($signed->getFiles() as $key => $value) {
            array_push($oldPath, $value->getFullPath());
        }
        $inventory
            ->setSigned($signed)
            ->setSignedUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $this->em->persist($inventory);
        
        if(count($data->files) > 0){
            if (isset($data->files) && $data->files) {
                foreach ($data->files as $item) {
                    $this->uploaderManager->signed($item, $inventory);
                }
            }
        }else {
            $inventory
                ->setSigned(null)
                ->setSignedUuid(null);

            $this->em->remove($signed);

        }
        $this->em->flush();

        foreach ($oldPath as $key => $item) {
            // suppresion de l'ancien image background
            if($item){
                $this->uploaderManager->deleteFile($item);
            }
        }
        return $inventory;
    }

    /**
     * Validation
     * @param Contract|null $contract
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(?Contract $contract, object $data, Agency $agency)
    {
        /** @var Tenant $tenant */
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        if (!$tenant) {
            throw new ExceptionApi('Le locataire est introuvable.', 
                ['msg' => 'Le locataire est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!$contract) {
            throw new ExceptionApi('Le contrat est introuvable.', 
                ['msg' => 'Le contrat est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        /** @var Inventory $check */
        $check = $this->inventoryRepository->findOneBy([
            'contract' => $contract,
            'agency' => $agency, 'type' => Inventory::TYPE[$data->type]
        ]);
        if ($check) {
            throw new ExceptionApi(Inventory::TYPE[$data->type] === Inventory::TYPE['ENTREE'] ? "L'etat des lieux d'entrée de cet contrat a été déja éffectue" :
                "L'etat des lieux de sortie de cet contrat a été déja éffectue");
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi('Vous n\'avez pas accès à cette ressource.', 
                ['msg' => 'Vous n\'avez pas accès à cette ressource.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Validation
     * @param Contract|null $contract
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirementsTwo(?Contract $contract, object $data, Agency $agency)
    {
        /** @var Tenant $tenant */
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        if (!$tenant) {
            throw new ExceptionApi('Le locataire est introuvable.', 
                ['msg' => 'Le locataire est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!$contract) {
            throw new ExceptionApi('Le contrat est introuvable.', 
                ['msg' => 'Le contrat est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        /** @var Inventory $check */
        $check = $this->inventoryRepository->findOneBy([
            'contract' => $contract,
            'agency' => $agency, 'type' => Inventory::TYPE[$data->type]
        ]);
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi('Vous n\'avez pas accès à cette ressource.', 
                ['msg' => 'Vous n\'avez pas accès à cette ressource.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
