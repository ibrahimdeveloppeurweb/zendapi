<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Worksite;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\WorksiteRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class WorksiteManager
{
    private $em;
    /** @var User */
    private $user;
    private $worksiteRepository;
    public function __construct(
        EntityManagerInterface $em,
        TokenStorageInterface $tokenStorage,
        WorksiteRepository $worksiteRepository
    ) {
        $this->em = $em;
        $this->worksiteRepository = $worksiteRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Worksite
     */
    public function create(object $data, Agency $agency): Worksite
    {
        $this->checkRequirements($data, $agency);
        $worksite = new Worksite();
        $this->add($data, $worksite, $agency);
        $this->em->flush();
        return $worksite;
    }

    /**
     * Function Add
     * @param object $data
     * @param Worksite $worksite
     * @return void
     */
    public function add(object $data, Worksite $worksite, Agency $agency)
    {
        $worksite
            ->setAgency($agency)
            ->setNumero($data->numero)
            ->setLibelle($data->libelle)
        ;
        $this->em->persist($worksite);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Worksite
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $worksite = $this->worksiteRepository->findOneByUuid($uuid);
        if (!$worksite) {
            throw new ExceptionApi('le type de chantier est introuvable',
                ['msg' => 'le type de chantier est introuvable'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->add($data, $worksite, $agency);
        $this->em->flush();
        return $worksite;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        $check = $this->worksiteRepository->findOneBy(['libelle' => $data->libelle, 'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi('Il existe déjà un type de chantier nommé '. $data->libelle . '.',
                ['msg' => 'Il existe déjà un type de chantier nommé '. $data->libelle . '.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $checkCode = $this->worksiteRepository->findOneBy(['numero' => $data->numero, 'agency' => $agency]);
        if ($checkCode) {
            throw new ExceptionApi('Il existe déjà un type de chantier portant le code '. $data->numero . '.',
                ['msg' => 'Il existe déjà un type de chantier portant le code '. $data->numero . '.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
