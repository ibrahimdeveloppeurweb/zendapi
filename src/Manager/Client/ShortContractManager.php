<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Entity\Client\Rental;
use App\Entity\Client\Tenant;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionInvoice;
use App\Entity\Client\ShortContract;
use Doctrine\ORM\EntityManagerInterface;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionInvoiceRepository;
use App\Repository\Client\ShortContractRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ShortContractManager
{
    /** @var EntityManagerInterface */
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $contraintManager;
    /** @var RentalRepository */
    private $rentalRepository;
    /** @var TenantRepository */
    private $tenantRepository;
    /** @var OptionInvoiceRepository */
    private $optionRepository;
    /** @var ShortContractRepository */
    private $contractRepository;
    /** @var InvoiceRepository */
    private $invoiceRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantRepository $tenantRepository,
        RentalRepository $rentalRepository,
        ContraintManager $contraintManager,
        TokenStorageInterface $tokenStorage,
        InvoiceRepository $invoiceRepository,
        OptionInvoiceRepository $optionRepository,
        ShortContractRepository $contractRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->contraintManager = $contraintManager;
        $this->tenantRepository = $tenantRepository;
        $this->rentalRepository = $rentalRepository;
        $this->optionRepository = $optionRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return ShortContract
     */
    public function create(object $data, Agency $agency)
    {
        $this->checkRequirements($data, $agency, false);
        /** @var Tenant $tenant */
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        /** @var Rental $rental */
        $rental = $this->rentalRepository->findOneByUuid($data->rental);
        $rental->setEtat(Rental::ETAT['RESERVE']);
        $this->em->persist($rental);

        //CONTRACT
        $contract = new ShortContract();
        $contract
            ->setAgency($agency)
            ->setRental($rental)
            ->setTenant($tenant)
            ->setEtat(ShortContract::ETAT['INACTIF']);
        $this->add($data, $contract);


        //FACTURE D'ENTREE
        $echeance = new \DateTime($data->echeance);
        $etat = $this->etat($echeance);
        $invoice = new Invoice();
        $invoice
            ->setAgency($agency)
            ->setShort($contract)
            ->setType(Invoice::TYPE['COURT-TERME'])
            ->setEtat(Invoice::ETAT[$etat])
            ->setDate(new \DateTime($data->dateEntr))
            ->setEcheance($echeance)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise)
            ->setLibelle("Facture à court terme " . $rental->getHouse()->getNom() . ' Porte N°' . $rental->getPorte());
        $this->em->persist($invoice);

        //OPTIONS DE LA FACTURE
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionInvoice();
                $option
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix)
                    ->setQte($item->qte)
                    ->setTva($item->tva)
                    ->setRemise($item->remise)
                    ->setTotal($item->total);
                $this->em->persist($option);
            }
        }

        $contract->setInvoice($invoice);
        $this->em->persist($contract);

        $this->em->flush();
        return $contract;
    }

    /**
     * @param object $data
     * @param ShortContract $contract
     * @param Agency $agency
     * @return ShortContract
     */
    public function update(object $data, string $contract, Agency $agency): ShortContract
    {
        $this->checkRequirements($data, $agency, true);
        /** @var ShortContract $contract */
        $contract = $this->contractRepository->findOneByUuid($contract);
        /** @var Invoice $invoice */
        $invoice = $contract->getInvoice();
        $this->add($data, $contract);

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
                $option = ($check !== null) ? $check : new OptionInvoice();
                $option
                    ->setAgency($agency)
                    ->setInvoice($invoice)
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
        return $contract;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return ShortContract
     */
    public function activate(string $uuid): ShortContract
    {
        /** @var ShortContract $contract */
        $contract = $this->contractRepository->findOneByUuid($uuid);
        if (!$contract) {
            throw new ExceptionApi('Contrat introuvable');
        }
        if ($contract->getEtat() !== ShortContract::ETAT['INACTIF']) {
            throw new ExceptionApi('Impossible d\'activer un contrat ' . strtolower($contract->getEtat()));
        }
        $contract->getRental()->setEtat(Rental::ETAT['OCCUPE']);
        $contract->setEtat(ShortContract::ETAT['ACTIF']);
        $this->em->persist($contract);
        $this->em->flush();
        return $contract;
    }

    /**
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var ShortContract $contract */
        $contract = $this->contractRepository->findOneByUuid($uuid);
        if (!$contract) {
            throw new ExceptionApi(
                'Contrat introuvable',
                ["msg" => 'Contrat introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->em->remove($contract);
        /** @var ShortContract $contracts */
        $contracts = $this->contractRepository->findNoResiliate($contract, $contract->getRental(), $contract->getAgency());
        if(!$contracts) {
            $contract->getRental()->setEtat(Rental::ETAT['DISPONIBLE']);
        }
        $this->em->flush();
        return $contract;
    }

    /**
     * @param \DateTime $echeance
     * @return string
     */
    public function etat(\DateTime $echeance): string
    {
        $etat = 'ATTENTE';
        $date = new \DateTime('now');
        if ($echeance < $date) {
            $etat = 'IMPAYE';
        }
        return $etat;
    }

    /**
     * @param object $item
     * @param ShortContract $contract
     * @return void
     */
    public function add(object $item, ShortContract $contract)
    {
        $contract
            ->setType(ShortContract::TYPE[$item->type])
            ->setDateSign(new \DateTime($item->dateSign))
            ->setDateEntr(new \DateTime($item->dateEntr))
            ->setDateFin(new \DateTime($item->dateFin))
            ->setEcheance(new \DateTime($item->echeance))
            ->setNbr($item->nbr)
            ->setMontant($item->montant)
            ->setLoyer($item->loyer);
        $this->em->persist($contract);
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @param boolean $up
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, bool $up)
    {
        $this->contraintManager->contract($agency);
        $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        if (!$tenant) {
            throw new ExceptionApi(
                "Ce locataire n'existe pas.",
                ["msg" => "Ce locataire n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($tenant->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce locataire.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce locataire."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Rental $rental */
        $rental = $this->rentalRepository->findOneByUuid($data->rental);
        /** @var ShortContract $short */
        $short = $this->contractRepository->findByBetwenPeriodeRental($rental, $data);
        if($short) {
            throw new ExceptionApi(
                "Cette locative n'est pas disponible sur cette période.",
                ["msg" => "Cette locative n'est pas disponible sur cette période."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($up === false && $rental->getEtat() === Rental::ETAT['INDISPONIBLE']) {
            throw new ExceptionApi(
                "Cette locative n'est plus sous la coupole de votre agence pour cause de résiliation.",
                ["msg" => "Cette locative n'est plus sous la coupole de votre agence pour cause de résiliation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($up === false && $rental->getEtat() !== Rental::ETAT['DISPONIBLE']) {
            throw new ExceptionApi(
                "Impossible de créer un contrat avec une locative occupée",
                ["msg" => "Impossible de créer un contrat avec une locative occupée."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
