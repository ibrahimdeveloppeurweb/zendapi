<?php

namespace App\Manager\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Equipment;
use App\Entity\Client\TypeBien;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\EquipmentRepository;
use App\Repository\Client\TypeBienRepository;
use Symfony\Component\HttpFoundation\Response;

class TypeBienManager
{
    private $em;
    private $typeBienRepository;
    public function __construct(
        EntityManagerInterface $em,
        TypeBienRepository $typeBienRepository
    ) {
        $this->em = $em;
        $this->typeBienRepository = $typeBienRepository;
    }

    /**
     * Ajouter un element
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Equipment
     */
    public function create(object $data, Agency $agency): TypeBien
    {
        $this->checkRequirements($data, $agency);
        $typeBien = new TypeBien();
        $this->add($data, $typeBien, $agency);
        $this->em->flush();

        return $typeBien;
    }

    /**
     * Modifier un element
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return TypeBien
     */
    public function update(object $data, string $uuid, Agency $agency): TypeBien
    {
        $this->checkRequirements($data, $agency);
        /** @var TypeBien $typeBien */
        $typeBien = $this->typeBienRepository->findOneByUuid($uuid);
        $this->add($data, $typeBien, $agency);
        $this->em->flush();

        return $typeBien;
    }

    /**
     * Supprimer un element
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var TypeBien $typeBien */
        $typeBien = $this->typeBienRepository->findOneByUuid($uuid);
        if(!$typeBien) {
            throw new ExceptionApi( "Le type de bien est introuvable.",
                ['msg' => "Le type de bien est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        // if(!$typeBien->getIsDelete()) {
        //     throw new ExceptionApi("Ce type de bien ne peut être supprimé.",
        //         ['msg' => "Ce type de bien ne peut être supprimé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        // }

        $this->em->remove($typeBien);
        $this->em->flush();
    }

    /**
     * Add element
     * @param object $data
     * @param TypeBien $typeBien
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, TypeBien $typeBien, Agency $agency): void
    {
        $typeBien
            ->settype(TypeBien::TYPE[$data->type])
            ->setLibelle($data->libelle)
            ->setDescription($data->description)
            ->setAgency($agency)
        ;
        $this->em->persist($typeBien);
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
            /** @var TypeBien $typeBien */
            $equipment = $this->typeBienRepository->findOneByUuid($data->uuid);
            if(!$equipment) {
                throw new ExceptionApi( "Le type est introuvable.",
                    ['msg' => "Le type de bien est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Vérifier si la valeur existe déjà dans la base de données
            $existe = $this->typeBienRepository->findOneByLibelle($data->libelle);
            if ($existe && $existe->getId() !== $typeBien->getId()) {
                throw new ExceptionApi("Le type de bien " . $data->libelle . " existe déjà.",
                    ['msg' => "Le type de bien " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        //En cas d'ajout
        if(!isset($data->uuid) && !TypeVariable::is_not_null($data->uuid)) {
            // $existe = $this->equipmentRepository->findOneByLibelle($data->libelle);
            // if ($existe) {
            //     throw new ExceptionApi("L'équipement " . $data->libelle . " existe déjà.",
            //         ['msg' => "L'équipement " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            // }

            $existe = $this->typeBienRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
            if ($existe) {
                throw new ExceptionApi("Le type de bien " . $data->libelle . " existe déjà.",
                    ['msg' => "Le type de bien " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}