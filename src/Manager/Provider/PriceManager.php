<?php

namespace App\Manager\Provider;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Entity\Provider\Price;
use App\Repository\Provider\PriceRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PriceManager
{
    private $em;
    /** @var User */
    private $user;
    private $priceRepository;
    private $providerRepository;

    public function __construct(
        EntityManagerInterface $em,
        ProviderRepository $providerRepository,
        TokenStorageInterface $tokenStorage,
        PriceRepository $priceRepository
    ) {
        $this->em = $em;
        $this->providerRepository = $providerRepository;
        $this->priceRepository = $priceRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Price
     */
    public function create(object $data, Agency $agency): Price
    {
        $this->checkRequirements($data, $agency);
        $price = new Price();
        $price
            ->setAgency($agency);
        $this->add($data, $price);
        $this->em->persist($price);
        $this->em->flush();
        return $price;
    }

    /**
     * @param object $data
     * @param Price $price
     * @return void
     */
    public function add(object $data, Price $price)
    {
        $price
            ->setLibelle($data->libelle);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Price
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var Price $provider */
        $price = $this->priceRepository->findOneByUuid($uuid);
        if (!$price) {
            throw new ExceptionApi('Prix introuvable');
        }
        $this->add($data, $price);
        $this->em->persist($price);
        $this->em->flush();
        return $price;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Price $provider */
        $price = $this->priceRepository->findOneByUuid($uuid);
        if (!$price) {
            throw new ExceptionApi('Prix introuvable');
        }
        
        $this->em->remove($price);
        $this->em->flush();
        return $price;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        if ($agency) {
            $checkC = $this->priceRepository->findOneBy(['agency' => $agency, 'libelle' => $data->libelle]);
            if ($checkC) {
                throw new ExceptionApi('Ce prix existe déja.',
                ['msg' => 'Ce prix existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        } else {
            $checkA = $this->priceRepository->findOneBy(['agency' => null, 'libelle' => $data->libelle]);
            if ($checkA) {
                throw new ExceptionApi('Ce prix existe déja.',
                ['msg' => 'Ce prix existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
