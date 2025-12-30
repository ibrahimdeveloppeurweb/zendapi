<?php

namespace App\Manager\Extra;

use App\Entity\Extra\Country;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CountryRepository;

class CountryManager
{
    private $em;
    private $countryRepository;
    public function __construct(
        EntityManagerInterface $em,
        CountryRepository $countryRepository
    ) {
        $this->em = $em;
        $this->countryRepository = $countryRepository;
    }

    public function create($data) {
        $country = new Country();
        $country
            ->setNom($data->nom)
            ->setIndicatif($data->indicatif)
            ->setCapital($data->capital)
            ->setIsoCode2($data->iso2)
            ->setIsoCode3($data->CountryCodes->iso3)
            ->setIsoNumber($data->CountryCodes->isoN)
            ->setLtd($data->tld)
        ;
        $this->em->persist($country);
        $this->em->flush();
    }
    
    public function update($data, $country) {
        $country = $this->countryRepository->findOneByUuid($country);
        $country->hydrate([$data]);
        $this->em->flush();
    }
}