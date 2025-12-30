<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Entity\Client\Famille;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\FamilleRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FamilleManager
{
    private $em;
    private $familleRepository;
    /** @var User */
    private $user;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        FamilleRepository $familleRepository
    ) {
        $this->em = $em;
        $this->familleRepository = $familleRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    { 
        $this->checkRequirements($agency, $data);
        $famille = new Famille();
        $famille->setAgency($agency);
        $famille = $this->add($data, $famille);
        $this->em->persist($famille);
        $this->em->flush();
        return $famille;
    }

    public function import($data, $agency) {

        foreach($data as $item) {
            $famille = new Famille();
            $famille->setAgency($agency);
            $famille = $this->add($item, $famille);
            
            $this->em->persist($famille);
            $this->em->flush();
        }
    }

    public function add($data, $famille)
    {
        $famille->setLibelle($data->libelle)
                ->setCodification($data->code);
        $this->em->persist($famille);
        return $famille;
    }

    public function update($data, $famille)
    {
        /** @var Famille $famille */
        $famille  = $this->familleRepository->findOneByUuid($famille);
        if (!$famille) {
            throw new ExceptionApi('Cette famille est introuvable.');
        }
        $famille = $this->add($data, $famille);
        $this->em->persist($famille);
        $this->em->flush();
        return $famille;
    }

    public function delete($famille, $agency)
    {
        $famille = $this->familleRepository->findOneByUuid($famille);
        if ($famille && $famille->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($famille);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette famille.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette famille."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function checkRequirements($agency, $data)
    {
        $check = $this->familleRepository->findOneBy(['agency' => $agency,'libelle' => $data->libelle]);
        $code = $this->familleRepository->findOneBy(['agency' => $agency,'codification' => $data->code]);
        if ($check) {
            throw new ExceptionApi('Une famille avec cet libelle existe déjà.',
                ['msg' => 'Une famille avec cet nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($code) {
            throw new ExceptionApi('Une famille avec cette  codification existe déjà.',
                ['msg' => 'Une famille avec cette codification existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
