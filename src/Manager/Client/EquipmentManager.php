<?php

namespace App\Manager\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Equipment;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\EquipmentRepository;
use Symfony\Component\HttpFoundation\Response;

class EquipmentManager
{
    private $em;
    private $equipmentRepository;
    public function __construct(
        EntityManagerInterface $em,
        EquipmentRepository $equipmentRepository
    ) {
        $this->em = $em;
        $this->equipmentRepository = $equipmentRepository;
    }

    /**
     * Ajouter un element
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Equipment
     */
    public function create(object $data, Agency $agency): Equipment
    {
        $this->checkRequirements($data, $agency);
        $equipment = new Equipment();
        $this->add($data, $equipment, $agency);
        $this->em->flush();

        return $equipment;
    }

    /**
     * Modifier un element
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Equipment
     */
    public function update(object $data, string $uuid, Agency $agency): Equipment
    {
        $this->checkRequirements($data, $agency);
        /** @var Equipment $equipment */
        $equipment = $this->equipmentRepository->findOneByUuid($uuid);
        $this->add($data, $equipment, $agency);
        $this->em->flush();

        return $equipment;
    }

    /**
     * Supprimer un element
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var Equipment $equipment */
        $equipment = $this->equipmentRepository->findOneByUuid($uuid);
        if(!$equipment) {
            throw new ExceptionApi( "L'équipement est introuvable.",
                ['msg' => "L'équipement est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if(!$equipment->getIsDelete()) {
            throw new ExceptionApi("Cet équipement ne peut être supprimé.",
                ['msg' => "Cet équipement ne peut être supprimé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($equipment);
        $this->em->flush();
    }

    /**
     * Add element
     * @param object $data
     * @param Equipment $equipment
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, Equipment $equipment, Agency $agency): void
    {
        $equipment
            ->setLibelle($data->libelle)
            ->setDescription($data->description)
            ->setAgency($agency)
        ;
        $this->em->persist($equipment);
    }

    /**
     * Validation
     * @param object $data
     * @param Agency|null $agency
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, ?Agency $agency): void
    {            
        if(!isset($data->libelle) || !TypeVariable::is_not_null($data->libelle)) {
            throw new ExceptionApi("Le libellé est requis.",
                ['msg' => "Le libellé est requis."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //En cas de modification
        if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
            /** @var Equipment $equipment */
            $equipment = $this->equipmentRepository->findOneByUuid($data->uuid);
            if(!$equipment) {
                throw new ExceptionApi( "L'équipement est introuvable.",
                    ['msg' => "L'équipement est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Vérifier si la valeur existe déjà dans la base de données
            $existe = $this->equipmentRepository->findOneByLibelle($data->libelle);
            if ($existe && $existe->getId() !== $equipment->getId()) {
                throw new ExceptionApi("L'équipement " . $data->libelle . " existe déjà.",
                    ['msg' => "L'équipement " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        //En cas d'ajout
        if(!isset($data->uuid) && !TypeVariable::is_not_null($data->uuid)) {
            // $existe = $this->equipmentRepository->findOneByLibelle($data->libelle);
            // if ($existe) {
            //     throw new ExceptionApi("L'équipement " . $data->libelle . " existe déjà.",
            //         ['msg' => "L'équipement " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            // }

            $existe = $this->equipmentRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
            if ($existe) {
                throw new ExceptionApi("L'équipement " . $data->libelle . " existe déjà.",
                    ['msg' => "L'équipement " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}