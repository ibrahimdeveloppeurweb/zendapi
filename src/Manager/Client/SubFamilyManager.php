<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Entity\Client\SubFamily;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\SubFamilyRepository;
use App\Repository\Client\FamilyRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SubFamilyManager
{
    private $em;
    private $familyRepository;
    private $subFamilyRepository;
    /** @var User */
    private $user;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        FamilyRepository $familyRepository,
        SubFamilyRepository $subFamilyRepository
    ) {
        $this->em = $em;
        $this->familyRepository = $familyRepository;
        $this->subFamilyRepository = $subFamilyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    { 
        $this->checkRequirements($agency, $data);
        $subFamily = new SubFamily();
        $subFamily->setAgency($agency);
        $subFamily = $this->add($data, $subFamily);
        
        $this->em->persist($subFamily);
        $this->em->flush();
        return $subFamily;
    }

    public function import($data, $agency) {

        foreach($data as $item) {
            
        $subFamily = new SubFamily();
        $subFamily->setAgency($agency);
        $subFamily = $this->add($item, $subFamily);
        
        $this->em->persist($subFamily);
        $this->em->flush();
        }
    }

    public function add($data, $subFamily)
    {
        if(is_object($data->family)) {
            $family = $this->familyRepository->findOneByUuid($data->family->uuid);
        }else {
            $family = $this->familyRepository->findOneByUuid($data->family);
        }
        $subFamily
            ->setLibelle($data->libelle)
            ->setFamily($family);
        $this->em->persist($subFamily);
        return $subFamily;
    }

    public function update($data, $subFamily)
    {
        /** @var SubFamily  $SubFamily */
        $subFamily = $this->subFamilyRepository->findOneByUuid($subFamily);
        if (!$subFamily) {
            throw new ExceptionApi('Cette sous-famille est introuvable.');
        }
        $subFamily = $this->add($data, $subFamily);

        $this->em->persist($subFamily);
        $this->em->flush();
        return $subFamily;
    }

    public function delete($subFamily, $agency)
    {
         /** @var SubFamily  $SubFamily */
         $subFamily = $this->subFamilyRepository->findOneByUuid($subFamily);
         if (!$subFamily) {
             throw new ExceptionApi('Cette sous-famille est introuvable.');
         }
        if ($subFamily && $subFamily->getAgency()->getUuid() === $agency->getUuid()) {         
            $this->em->remove($subFamily);
            $this->em->flush();            
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé ce sous-famille.",
                ['msg' => "Vous n'etes pas autorisé a supprimé ce sous-famille."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function checkRequirements($agency, $data)
    {
        $check = $this->subFamilyRepository->findOneBy(['agency' => $agency,'libelle' => $data->libelle]);
        if ($check) {
            throw new ExceptionApi('Un sous-famille avec cet libelle existe déjà.',
                ['msg' => 'Un sous-famille avec cet nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $subFamily = $this->subFamilyRepository->findOneByLibelle($data->libelle);
        if (!($subFamily && $subFamily->getLibelle() == $data->libelle)) {
            if ($check) {
                throw new ExceptionApi(
                    'Cette sous-famille existe déjà.',
                    ['msg' => 'Cette sous-famille existe déjà.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        
    }
}
