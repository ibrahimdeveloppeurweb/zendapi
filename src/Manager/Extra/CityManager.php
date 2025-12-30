<?php

namespace App\Manager\Extra;

use App\Entity\Extra\City;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CityRepository;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Extra\CountryRepository;

class CityManager
{
    private $em;
    private $cityRepository;
    private $countryRepository;
    public function __construct(
        EntityManagerInterface $em,
        CityRepository $cityRepository,
        CountryRepository $countryRepository
    ) {
        $this->em = $em;
        $this->cityRepository = $cityRepository;
        $this->countryRepository = $countryRepository;
    }

    public function create($data) {
        $country = $this->countryRepository->findOneByUuid($data->country);
        $city = new City();
        $city
            ->setCountry($country)
            ->setLibelle($data->libelle)
        ;
        $this->em->persist($city);
        $this->em->flush();
        return $city;
    }
    
    public function edit($uuid, $data)
    {
        $city = $this->cityRepository->findOneByUuid($uuid);
        if (!$city) {
            throw new ExceptionApi("ville introuvable.", 
                ['msg' => "ville introuvable."], Response::HTTP_NOT_FOUND);
        }
        $city = $this->add($data, $city);
        $this->em->flush();
        return $city;
    }
    /**
     * Supprimer un element
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid): void
    {
        /** @var City $city */
        $city = $this->cityRepository->findOneByUuid($uuid);
        if(!$city) {
            throw new ExceptionApi( "ville est introuvable.",
                ['msg' => "ville est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($city);
        $this->em->flush();
    }

    
    /**
     * Add element
     * @param object $data
     * @param City $city
     * @return void
     */
    public function add(object $data, City $city)
    {
        $country = $this->countryRepository->find($data->country);
        $city
            ->setLibelle($data->libelle)
            ->setCountry($country);
        ;
        $this->em->persist($city);
        return $city;
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data): void
    {            
        if(!isset($data->libelle) || !TypeVariable::is_not_null($data->libelle)) {
            dd($data);
            throw new ExceptionApi("Le libellé est requis.",
                ['msg' => "Le libellé est requis."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //En cas de modification
        if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
            /** @var City $city */
            $city = $this->cityRepository->findOneByUuid($data->uuid);
            if(!$city) {
                throw new ExceptionApi( "ville est introuvable.",
                    ['msg' => "ville est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Vérifier si la valeur existe déjà dans la base de données
            $existe = $this->cityRepository->findOneByLibelle($data->libelle);
            if ($existe && $existe->getId() !== $city->getId()) {
                throw new ExceptionApi("ville " . $data->libelle . " existe déjà.",
                    ['msg' => "ville " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        //En cas d'ajout
        if(!isset($data->uuid) && !TypeVariable::is_not_null($data->uuid)) {
            
            $existe = $this->cityRepository->findOneBy(['libelle' => $data->libelle]);
            if ($existe) {
                throw new ExceptionApi("ville " . $data->libelle . " existe déjà.",
                    ['msg' => "ville " . $data->libelle . " existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}