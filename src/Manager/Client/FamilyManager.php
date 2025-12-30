<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Entity\Client\Family;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\FamilyRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FamilyManager
{
    private $em;
    private $familyRepository;
    /** @var User */
    private $user;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        FamilyRepository $familyRepository
    ) {
        $this->em = $em;
        $this->familyRepository = $familyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    { 
        $this->checkRequirements($agency, $data);
        $family = new Family();
        $family->setAgency($agency);
        $family = $this->add($data, $family);
        
        $this->em->persist($family);
        $this->em->flush();
        return $family;
    }

    public function import($data, $agency) {

        foreach($data as $item) {
            
        $family = new Family();
        $family->setAgency($agency);
        $family = $this->add($item, $family);
        
        $this->em->persist($family);
        $this->em->flush();
        }
    }

    public function add($data, $family)
    {
        $family
            ->setLibelle($data->libelle);
        $this->em->persist($family);
        return $family;
    }

    public function update($data, $family)
    {
        /** @var Family $family */
        $family  = $this->familyRepository->findOneByUuid($family);
        if (!$family) {
            throw new ExceptionApi('Cette famille est introuvable.');
        }
        $family = $this->add($data, $family);
        $this->em->persist($family);
        $this->em->flush();
        return $family;
    }

    public function delete($family, $agency)
    {
        $family = $this->familyRepository->findOneByUuid($family);
        if ($family && $family->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($family);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette famille.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette famille."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function checkRequirements($agency, $data)
    {
        $check = $this->familyRepository->findOneBy(['agency' => $agency,'libelle' => $data->libelle]);
        if ($check) {
            throw new ExceptionApi('Une famille avec cet libelle existe déjà.',
                ['msg' => 'Une famille avec cet nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
