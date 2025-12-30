<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Entity\Client\SousFamille;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\FamilleRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\SousFamilleRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SousFamilleManager
{
    private $em;
    private $familleRepository;
    private $sousFamilleRepository;
    /** @var User */
    private $user;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        FamilleRepository $familleRepository,
        SousFamilleRepository $sousFamilleRepository
    ) {
        $this->em = $em;
        $this->familleRepository = $familleRepository;
        $this->sousFamilleRepository = $sousFamilleRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    { 
        $this->checkRequirements($agency, $data);
        $sousFamille = new SousFamille();
        $sousFamille->setAgency($agency);
        $sousFamille = $this->add($data, $sousFamille);
        $this->em->persist($sousFamille);
        $this->em->flush();
        return $sousFamille;
    }

    public function import($data, $agency) {

        foreach($data as $item) {
            $sousFamille = new SousFamille();
            $sousFamille->setAgency($agency);
            $sousFamille = $this->add($item, $sousFamille);
            
            $this->em->persist($sousFamille);
            $this->em->flush();
        }
    }

    public function add($data, $sousFamille)
    {
        /** @var Famille $famille */
        $famille  = $this->familleRepository->findOneByUuid($data->famille);
        $sousFamille->setFamille($famille);
        $sousFamille->setLibelle($data->libelle)
                     ->setCodification($data->code);
        $this->em->persist($sousFamille);
        return $sousFamille;
    }

    public function update($data, $sousFamille)
    {
        /** @var SousFamille $sousFamille */
        $sousFamille  = $this->sousFamilleRepository->findOneByUuid($sousFamille);
        if (!$sousFamille) {
            throw new ExceptionApi('Cette sousFamille est introuvable.');
        }
        $sousFamille = $this->add($data, $sousFamille);
        $this->em->persist($sousFamille);
        $this->em->flush();
        return $sousFamille;
    }

    public function delete($sousFamille, $agency)
    {
        $sousFamille = $this->sousFamilleRepository->findOneByUuid($sousFamille);
        if ($sousFamille && $sousFamille->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($sousFamille);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette sousFamille.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette sousFamille."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function checkRequirements($agency, $data)
    {
        
        $check = $this->sousFamilleRepository->findOneBy(['agency' => $agency,'libelle' => $data->libelle]);
        $code = $this->sousFamilleRepository->findOneBy(['agency' => $agency,'codification' => $data->code]);
      

        if ($check) {
            throw new ExceptionApi('Une sous famille avec cet libelle existe déjà.',
                ['msg' => 'Une sous famille avec cet nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($code) {
            throw new ExceptionApi('Une sous famille avec cette  codification existe déjà.',
                ['msg' => 'Une sous famille avec cette codification existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
