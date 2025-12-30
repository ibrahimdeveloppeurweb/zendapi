<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Equipment;
use App\Entity\Client\InventoryModel;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Client\PieceInventoryModel;
use App\Repository\Client\PieceRepository;
use App\Entity\Client\OptionInventoryModel;
use App\Repository\Client\HomeTypeRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\EquipmentRepository;
use App\Repository\Client\InventoryModelRepository;
use App\Repository\Client\OptionInventoryModelRepository;
use App\Repository\Client\PieceInventoryModelRepository;
use App\Repository\Client\TypeBienRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class InventoryModelManager
{
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $pieceRepository;
    private $optionRepository;
    private $homeTypeRepository;
    private $equipmentRepository;
    private $inventoryModelRepository;
    private $typeBienRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        PieceInventoryModelRepository $pieceRepository,
        TokenStorageInterface $tokenStorage,
        HomeTypeRepository $homeTypeRepository,
        EquipmentRepository $equipmentRepository,
        OptionInventoryModelRepository $optionRepository,
        InventoryModelRepository $inventoryModelRepository,
        TypeBienRepository $typeBienRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->pieceRepository = $pieceRepository;
        $this->optionRepository = $optionRepository;
        $this->homeTypeRepository = $homeTypeRepository;
        $this->equipmentRepository = $equipmentRepository;
        $this->inventoryModelRepository = $inventoryModelRepository;
        $this->typeBienRepository = $typeBienRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un etat des lieux
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return InventoryModel
     */
    public function create(object $data, Agency $agency): InventoryModel
    {
        $this->checkRequirements($data, $agency);
    
        $model = new InventoryModel();
        $model->setAgency($agency);
        $this->add($data, $model, $agency);
       
        $this->em->flush();
        return $model;
    }

    /**
     * Sauvegarde des pieces un etat des lieux
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     */
    public function createByPiece(object $data, Agency $agency)
    {
        /** @var InventoryModel $check */
        $check = $this->inventoryModelRepository->findOneBy(["agency" => $agency]);

        /** @var HomeType $check */
        $type = $this->homeTypeRepository->findOneByUuid($data->type);

        $model = $check ? $check : new InventoryModel();
        $model
            ->setAgency($agency)
            ->setType($type)
        ;
        $this->em->persist($model);

        $pieceR = null;
        foreach ($data->pieces as $item) {
            /** @var PieceInventoryModel $pieceExist */
            $pieceExist = $this->pieceRepository->findOneByUuid($item->uuid);
            $piece = $pieceExist ? $pieceExist : new PieceInventoryModel();
            $piece
                ->setAgency($agency)
                ->setInventoryModel($model)
                ->setLibelle($item->libelle);
            $this->em->persist($piece);

            foreach ($item->options as $row) {
                /** @var Equipment $equipment */
                $equipment = $this->equipmentRepository->findOneByUuid($row->equipment);
                if (!$equipment) {
                    throw new ExceptionApi('L\'équipement est introuvable.', 
                        ['msg' => 'L\'équipement est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                /** @var OptionInventoryModel $optionExist */
                $optionExist = $this->optionRepository->findOneByUuid($row->uuid);
                $option = $optionExist ? $optionExist : new OptionInventoryModel();
                $option
                    ->setAgency($agency)
                    ->setPieceInventoryModel($piece)
                    ->setEquipment($equipment)
                ;
                $this->em->persist($option);
                $piece->addOption($option);
            }
            $pieceR = $piece;
        }
        // $this->em->flush();

        $data = [];
        $data['id'] = $model->getId();    
        $data['uuid'] = $model->getUuid();    
        $data['piece'] = $piece;    
        return $data;
    }

    /**
     * Modiifier un etat des lieux
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return InventoryModel
     */
    public function update(object $data, string $uuid, Agency $agency): InventoryModel
    {
        /** @var InventoryModel $model */
        $model = $this->inventoryModelRepository->findOneByUuid($uuid);
        if (!$model) {
            throw new ExceptionApi('L\'état des lieux est introuvable.', 
                ['msg' => 'L\'état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        $this->add($data, $model, $agency);
        $this->em->persist($model);
        $this->em->flush();

        return $model;
    }

    /**
     * Supprimer un etat des lieux
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var InventoryModel $model */
        $model = $this->inventoryModelRepository->findOneByUuid($uuid);
        if (!$model) {
            throw new ExceptionApi('Model d\'état des lieux est introuvable.', 
                ['msg' => 'Model d\'état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->remove($model);
        $this->em->flush();
    }

    /**
     * Fonction Add
     * @param object $data
     * @param InventoryModel $model
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, InventoryModel $model, Agency $agency)
    {
        /** @var TypeBien $check */
        $type = $this->typeBienRepository->findOneByUuid($data->type);

        $model->setType($type);
        $this->em->persist($model);


        //Verifier les pieces supprimées
        
        foreach ($model->getPieces() as $key => $value) {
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
            /** @var PieceInventoryModel $pieceExist */
            $pieceExist = $this->pieceRepository->findOneByUuid($item->uuid);
            $piece = $pieceExist ? $pieceExist : new PieceInventoryModel();
          
            $piece
                ->setAgency($agency)
                ->setInventoryModel($model)
                ->setLibelle($item->libelle)
            ;
            $this->em->persist($piece);
            $model->addPiece($piece);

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
                /** @var OptionInventoryModel $optionExist */
                $optionExist = $this->optionRepository->findOneByUuid($row->uuid);
                $option = $optionExist ? $optionExist : new OptionInventoryModel();
                $option
                    ->setAgency($agency)
                    ->setPieceInventoryModel($piece)
                    ->setEquipment($equipment)
                ;
                $this->em->persist($option);
                $piece->addOption($option);
            }
        }
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {

    }
}
