<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionInvoice;
use App\Entity\Client\ShortContract;
use App\Entity\Client\ExtendContract;
use Doctrine\ORM\EntityManagerInterface;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepository;
use App\Repository\Client\ShortContractRepository;
use App\Repository\Client\ExtendContractRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ExtendContractManager
{
    /** @var EntityManagerInterface */
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $contraintManager;
    /** @var TenantRepository */
    private $tenantRepository;
    /** @var OptionInvoiceRepository */
    private $optionRepository;
    /** @var ShortContractRepository */
    private $contractRepository;
    /** @var ExtendContractRepository */
    private $extendRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantRepository $tenantRepository,
        ContraintManager $contraintManager,
        TokenStorageInterface $tokenStorage,
        OptionInvoiceRepository $optionRepository,
        ShortContractRepository $contractRepository,
        ExtendContractRepository $extendRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->extendRepository = $extendRepository;
        $this->contraintManager = $contraintManager;
        $this->tenantRepository = $tenantRepository;
        $this->optionRepository = $optionRepository;
        $this->contractRepository = $contractRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return ExtendContract
     */
    public function create(object $data, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var ShortContract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);

        $extend = new ExtendContract();
        $extend
            ->setAgency($agency)
            ->setContract($contract);
        $this->add($data, $extend);
        $this->em->persist($extend);

        //OPTIONS DE LA FACTURE
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $option = new OptionInvoice();
                $option
                    ->setAgency($agency)
                    ->setInvoice($contract->getInvoice())
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix)
                    ->setQte($item->qte)
                    ->setTva($item->tva)
                    ->setRemise($item->remise)
                    ->setTotal($item->total);
                $this->em->persist($option);
            }
        }

        $this->em->flush();
        return $extend;
    }

    /**
     * Modifier un renouvellement de contrat
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        /** @var ExtendContract $extend */
        $extend = $this->extendRepository->findOneByUuid($uuid);
        $this->checkRequirements($data, $agency);
        if ($extend->getEtat() !== ExtendContract::ETAT['ACTIF']) {
            $this->add($data, $extend);
            $invoice = $extend->getContract()->getInvoice();
            $invoice
                ->setMontant($data->montant)
                ->setMontantHt($data->montantHt)
                ->setMontantTva($data->montantTva)
                ->setMontantRemise($data->montantRemise);
            $this->em->persist($invoice);

            foreach ($invoice->getOptions() as $key => $value) {
                $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
                if ($uuidO !== null) {
                    if (!in_array($value->getUuid(), $uuidO)) {
                        $this->em->remove($value);
                    }
                } else {
                    $this->em->remove($value);
                }
            }
            //OPTOPNS DE LA FACTURE
            if (!empty($data->options)) {
                foreach ($data->options as $item) {
                    $check = $this->optionRepository->findOneByUuid($item->uuid);
                    $options = ($check !== null) ? $check : new OptionInvoice();
                    $options
                        ->setAgency($agency)
                        ->setInvoice($invoice)
                        ->setLibelle($item->libelle)
                        ->setQte($item->qte)
                        ->setTva($item->tva)
                        ->setRemise($item->remise)
                        ->setPrix($item->prix)
                        ->setTotal($item->total);
                    $this->em->persist($options);
                }
            }
            $this->em->persist($extend);
            $this->em->flush();
            return $extend;
        } else {
            throw new ExceptionApi(
                "Cet prologement a été déja activé.",
                ["msg" => "Cet prologement a été déja activé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Valider un renouvellement de contrat
     * @param string $uuid
     * @throws ExceptionApi
     * @return ExtendContract
     */
    public function activate(string $uuid): ExtendContract
    {
        /** @var ExtendContract $extend */
        $extend = $this->extendRepository->findOneByUuid($uuid);
        if(!$extend) {
            throw new ExceptionApi(
                "Le renouvellement est introuvable.",
                ["msg" => "Le renouvellement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if($extend && $extend->getEtat() === ExtendContract::ETAT['ACTIF']) {
            throw new ExceptionApi(
                "Cet renouvellement a déjà été activé.",
                ["msg" => "Cet renouvellement a déjà été activé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $contract = $extend->getContract();
        if ($contract->getEtat() !== ShortContract::ETAT['ACTIF']) {
            throw new ExceptionApi(
                "Le contrat du prolongement n'est pas actif. Veuillez l'activer.",
                ["msg" => "Le contrat du prolongement n'est pas actif. Veuillez l'activer."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        //On recupere le precedent renouvellement actif dans le but de le passer a resilier
        $extendOld = $this->extendRepository->findOneBy(['etat' => ShortContract::ETAT['ACTIF'], 'contract' => $contract]);
        if ($extendOld) {
            $extendOld->setEtat(ShortContract::ETAT['EXPIRER']);
            $this->em->persist($extendOld);
        }
        //
        $contract
            ->setMontant($extend->getMontantN())
            ->setNbr($extend->getNbrJour())
            ->setDateFin($extend->getDateFinN());
        $this->em->persist($contract);

        $extend->setEtat(ExtendContract::ETAT['ACTIF']);
        $this->em->persist($extend);
        $this->em->flush();

        //Envoi d'SMS et MAIL
        // $this->tenantMailing->extend($extend);
        // $this->tenantSms->extend($extend);
        return $extend;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var ExtendContract $extend */
        $extend = $this->extendRepository->findOneByUuid($uuid);
        if (!$extend) {
            throw new ExceptionApi(
                "Ce prolongement est introuvable.",
                ["msg" => "Ce prolongement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($extend);
        $this->em->flush();
    }

    /**
     * Add fonction
     * @param object $data
     * @param ExtendContract $extend
     * @return void
     */
    public function add(object $data, ExtendContract $extend)
    {
        $extend
            ->setEtat(ExtendContract::ETAT['INACTIF'])
            ->setMontantContrat($data->montantContrat)
            ->setMontant($data->montant)
            ->setNbrJour($data->nbrJour)
            ->setNbrHeure($data->nbrHeure)
            ->setDate(new \DateTime($data->date))
            ->setEcheance(new \DateTime($data->echeance))
            ->setDateFinP(new \DateTime($data->dateFinP))
            ->setDateFinN(new \DateTime($data->dateFinN))
            ->setMontantN($data->montantN)
        ;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @param boolean $up
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        $this->contraintManager->contract($agency);
        /** @var ShortContract $contract */
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        if (!$contract) {
            throw new ExceptionApi("Ce contrat est introuvable.",
                ["msg" => "Ce contrat est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        if (!$tenant) {
            throw new ExceptionApi("Ce locataire n'existe pas.",
                ["msg" => "Ce locataire n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($tenant->getAgency() !== $agency) {
            throw new ExceptionApi("Vous ne pouvez pas avoir accès aux données de ce locataire.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce locataire."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi("Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
