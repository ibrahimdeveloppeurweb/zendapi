<?php

namespace App\Manager\Provider;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Entity\Provider\Job;
use App\Repository\Provider\JobRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class JobManager
{
    private $em;
    /** @var User */
    private $user;
    private $jobRepository;
    private $providerRepository;

    public function __construct(
        EntityManagerInterface $em,
        ProviderRepository $providerRepository,
        TokenStorageInterface $tokenStorage,
        JobRepository $jobRepository
    ) {
        $this->em = $em;
        $this->providerRepository = $providerRepository;
        $this->jobRepository = $jobRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Job
     */
    public function create(object $data, Agency $agency): Job
    {
        $this->checkRequirements($data, $agency);
        $job = new Job();
        $job
            ->setAgency($agency);
        $this->add($data, $job);
        $this->em->persist($job);
        $this->em->flush();
        return $job;
    }

    /**
     * @param object $data
     * @param Job $job
     * @return void
     */
    public function add(object $data, Job $job)
    {
        $job
            ->setLibelle($data->libelle);
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return Job
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var Job $provider */
        $job = $this->jobRepository->findOneByUuid($uuid);
        if (!$job) {
            throw new ExceptionApi('Corps de metier introuvable');
        }
        $this->add($data, $job);
        $this->em->persist($job);
        $this->em->flush();
        return $job;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var Job $provider */
        $job = $this->jobRepository->findOneByUuid($uuid);
        if (!$job) {
            throw new ExceptionApi('Corps de metier introuvable');
        }
        
        $this->em->remove($job);
        $this->em->flush();
        return $job;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        if ($agency) {
            $checkC = $this->jobRepository->findOneBy(['agency' => $agency, 'libelle' => $data->libelle]);
            if ($checkC) {
                throw new ExceptionApi('Ce corps de metier existe déja.',
                ['msg' => 'Ce corps de metier existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        } else {
            $checkA = $this->jobRepository->findOneBy(['agency' => null, 'libelle' => $data->libelle]);
            if ($checkA) {
                throw new ExceptionApi('Ce corps de metier existe déja.',
                ['msg' => 'Ce corps de metier existe déja.'], Response::HTTP_UNPROCESSABLE_ENTITY);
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
