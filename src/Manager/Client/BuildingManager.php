<?php

namespace App\Manager\Client;

use App\Entity\Client\Home;
use App\Entity\Admin\Agency;
use App\Entity\Client\Building;
use App\Entity\Client\HomeType;
use App\Exception\ExceptionApi;
use App\Entity\Client\Promotion;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\BuildingRepository;
use App\Repository\Client\HomeTypeRepository;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\HttpFoundation\Response;

class BuildingManager
{
    private $em;
    private $homeTypeRepository;
    private $buildingRepository;
    private $promotionRepository;
    public function __construct(
        EntityManagerInterface $em,
        HomeTypeRepository $homeTypeRepository,
        BuildingRepository $buildingRepository,
        PromotionRepository $promotionRepository
    )
    {
        $this->em = $em;
        $this->homeTypeRepository = $homeTypeRepository;
        $this->buildingRepository = $buildingRepository;
        $this->promotionRepository = $promotionRepository;
    }

    /**
     * Ajouter un immeuble
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Building
     */
    public function create(object $data, Agency $agency): Building
    {
        /** @var Building $building */
        $building = $this->buildingRepository->findOneByUuid($data->uuid);
        $this->checkRequirements($data, $building, $agency);
        /** @var Promotion $promotion */
        $promotion = $this->promotionRepository->findOneByUuid($data->promotion);

        $building = $building ? $building : new Building();
        $this->add($data, $building, $promotion, $agency);
        
        if (!empty($data->appartements)) {
            foreach ($data->appartements as $appartement) {
                /** @var HomeType $type */
                $type = $this->homeTypeRepository->findOneByUuid($appartement->type);
                $home = new Home();
                $home
                    ->setType($type)
                    ->setAgency($agency)
                    ->setPromotion($promotion)
                    ->setBuilding($building)
                    ->setIlot($appartement->etage)
                    ->setLot($appartement->porte)
                    ->setMontant($appartement->montant)
                    ->setSuperficie($appartement->superficie)
                ;
                $this->em->persist($home);
            }
        }

        $this->em->flush();
        return $building;
    }

    /**
     * Modifier un immeuble
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Building
     */
    public function update(object $data, string $uuid, Agency $agency): Building
    {
        /** @var Building $building */
        $building = $this->buildingRepository->findOneByUuid($uuid);
        if (!$building) {
            throw new ExceptionApi('Cet immeuble est introuvable.',
                ['msg' => 'Cet immeuble est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->checkRequirements($data, $building, $agency);
        $this->add($data, $building, $building->getPromotion(), $agency);

        return $building;
    }

    /**
     * Add fonction
     * @param object $data
     * @param Building $building
     * @param Promotion $promotion
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, Building $building, Promotion $promotion, Agency $agency)
    {
        $building
            ->setAgency($agency)
            ->setPromotion($promotion)
            ->setLibelle($data->libelle)
            ->setNiveau($data->niveau)
            ->setSuperficie($data->superficie)
        ;
        $this->em->persist($building);
    }

    /**
     * Supprimer un batiment
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Building $building */
        $building = $this->buildingRepository->findOneByUuid($uuid);
        if ($building) {
            throw new ExceptionApi('Cet immeuble est introuvable.',
                ['msg' => 'Cet immeuble est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->remove($building);
        $this->em->flush();
    }

    public function checkRequirements(object $data, ?Building $building, Agency $agency)
    {
        $promotion = $this->promotionRepository->findOneByUuid($data->promotion);
        if (!$promotion) {
            throw new ExceptionApi('Cette promotion est introuvable.',
                ['msg' => 'Cette promotion est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if(null === $building) {
            $check = $this->buildingRepository->findOneBy(['agency' => $agency, 'promotion' => $promotion, 'libelle' => $data->libelle]);
            if ($check) {
                throw new ExceptionApi('Cet immeuble existe déja.',
                    ['msg' => 'Cet immeuble existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}