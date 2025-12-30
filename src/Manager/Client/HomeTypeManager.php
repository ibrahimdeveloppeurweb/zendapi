<?php

namespace App\Manager\Client;

use App\Exception\ExceptionApi;
use App\Entity\Client\HomeType;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\HomeTypeRepository;
use Symfony\Component\HttpFoundation\Response;  
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class HomeTypeManager
{
    private $em;
    private $homeRepository;
    /** @var User */
    private $user;
    private $homeTypeRepository;
    public function __construct(
        EntityManagerInterface $em,
        HomeRepository $homeRepository,
        TokenStorageInterface $tokenStorage,
        HomeTypeRepository $homeTypeRepository
    )
    {
        $this->em = $em;
        $this->homeRepository = $homeRepository;
        $this->homeTypeRepository = $homeTypeRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency) 
    {
        $this->checkRequirements($data, $agency);
        $homeType = new HomeType();
        $homeType
            ->setAgency($agency)
            ->setLibelle($data->libelle)
            ->setDescription($data->description)
        ;      
        
        $this->em->persist($homeType);            
        $this->em->flush();
    }

    public function update($data, $homeType) {  
        $homeType = $this->homeTypeRepository->findOneByUuid($homeType);
        $homeType->setLibelle($data->libelle);
        $homeType->setDescription($data->description);
        $this->em->persist($homeType);
        $this->em->flush();
    }


    public function delete($homeType, $agency) {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimer cette maison.",
                ['msg' => "Vous n'etes pas autorisé a supprimer cette maison."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $homeType = $this->homeTypeRepository->findOneByUuid($homeType);
        $check = $this->homeRepository->findBy(['type' => $homeType, 'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi("Vous ne pouvez supprimer cet type de maison car elle a déja été attribue a une maison.",
                ['msg' => "Vous ne pouvez supprimer cet type de maison car elle a déja été attribue a une maison."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($homeType);
        $this->em->flush();
    }
    
    public function checkRequirements($data, $agency)
    {
        $check = $this->homeTypeRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi("Ce type de maison ".$data->libelle." existe déjà.",
            ['msg' => "Ce type de maison ".$data->libelle." existe déjà."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
            ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
    
}
