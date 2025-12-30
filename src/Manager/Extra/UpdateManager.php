<?php

namespace App\Manager\Extra;

use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Entity\Client\Tenant;
use App\Exception\ExceptionApi;
use App\Entity\Client\Customer;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Response;

class UpdateManager
{
    private $em;
    private $ownerRepository;
    private $tenantRepository;
    private $customerRepository;
    public function __construct(
        EntityManagerInterface $em,
        OwnerRepository $ownerRepository,
        TenantRepository $tenantRepository,
        CustomerRepository $customerRepository
    )
    {
        $this->em = $em;
        $this->ownerRepository = $ownerRepository;
        $this->tenantRepository = $tenantRepository;
        $this->customerRepository = $customerRepository;
    }

    /**
     * Mise a jour des donnee personnels des locataires, proprietaires et clients
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Tenant|Owner|Customer|void
     */
    public function update(object $data)
    {
        $this->checkRequirements($data);
        if ($data->type === 'TENANT') {
            /** @var Tenant $tenant */
            $tenant = $this->tenantRepository->findOneByUuid($data->uuid);
            $tenant
                ->setTelephone($data->telephone)
                ->setEmail($data->email)
            ;
            $this->em->persist($tenant);
            $this->em->flush();
            return $tenant;
        } elseif($data->type === 'OWNER') {
            /** @var Owner $owner */
            $owner = $this->ownerRepository->findOneByUuid($data->uuid);
            $owner
                ->setTelephone($data->telephone)
                ->setEmail($data->email)
            ;
            $this->em->persist($owner);
            $this->em->flush();
            return $owner;
        } elseif($data->type === 'CUSTOMER') {
            /** @var Customer $customer */
            $customer = $this->customerRepository->findOneByUuid($data->uuid);
            $customer
                ->setTelephone($data->telephone)
                ->setEmail($data->email)
            ;
            $this->em->persist($customer);
            $this->em->flush();
            return $customer;
        }
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data) {
        if ($data->type === 'TENANT') {
            /** @var Tenant $tenant */
            $tenant = $this->tenantRepository->findOneByUuid($data->uuid);
            if(!$tenant) {
                throw new ExceptionApi(
                    'Le locataire est introuvable.',
                    ['msg' => 'Le locataire est introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if ($data->type === 'OWNER') {
            /** @var Owner $owner */
            $owner = $this->ownerRepository->findOneByUuid($data->uuid);
            if(!$owner) {
                throw new ExceptionApi(
                    'Le propriétaire est introuvable.',
                    ['msg' => 'Le propriétaire est introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if ($data->type === 'CUSTOMER') {
            /** @var Customer $customer */
            $customer = $this->customerRepository->findOneByUuid($data->uuid);
            if(!$customer) {
                throw new ExceptionApi(
                    'Le client est introuvable.',
                    ['msg' => 'Le client est introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}