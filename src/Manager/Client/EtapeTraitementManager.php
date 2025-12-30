<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\EtapeTraitement;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\EtapeTraitementRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class EtapeTraitementManager
{
    private $em;
    /** @var User */
    private $user;
    private $etapeTraitementRepository;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        EtapeTraitementRepository $etapeTraitementRepository
    ) {
        $this->em = $em;
        $this->etapeTraitementRepository = $etapeTraitementRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return EtapeTraitement
     */
    public function create(object $data, Agency $agency): EtapeTraitement
    {
        $this->checkRequirements($data, $agency);
        $etapeTraitement = new EtapeTraitement();
        $etapeTraitement
            ->setAgency($agency);
        $this->add($data, $etapeTraitement);
        $this->em->persist($etapeTraitement);
        $this->em->flush();
        return $etapeTraitement;
    }

    /**
     * @param object $data
     * @param EtapeTraitement $etapeTraitement
     * @return void
     */
    public function add(object $data, EtapeTraitement $etapeTraitement)
    {
        $etapeTraitement
            ->setLibelle($data->libelle);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return EtapeTraitement
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var EtapeTraitement $etapeTraitement */
        $etapeTraitement = $this->etapeTraitementRepository->findOneByUuid($uuid);
        if (!$etapeTraitement) {
            throw new ExceptionApi('Etape Traitement introuvable');
        }
        $this->add($data, $etapeTraitement);
        $this->em->persist($etapeTraitement);
        $this->em->flush();
        return $etapeTraitement;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var EtapeTraitement $etapeTraitement */
        $etapeTraitement = $this->etapeTraitementRepository->findOneByUuid($uuid);
        if (!$etapeTraitement) {
            throw new ExceptionApi('Etape Traitement introuvable');
        }
  
        $this->em->remove($etapeTraitement);
        $this->em->flush();
        return $etapeTraitement;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        if ($agency) {
            $checkC = $this->etapeTraitementRepository->findOneBy(['agency' => $agency, 'libelle' => $data->libelle]);
            if ($checkC) {
                throw new ExceptionApi('Cette étape existe déja.',
                ['msg' => 'Cette étape existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        } else {
            $checkA = $this->etapeTraitementRepository->findOneBy(['agency' => null, 'libelle' => $data->libelle]);
            if ($checkA) {
                throw new ExceptionApi('Cette étape existe déja.',
                ['msg' => 'Cette étape existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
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
