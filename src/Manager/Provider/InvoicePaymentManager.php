<?php

namespace App\Manager\Provider;

use App\Entity\Accounting\Operation;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Entity\Provider\InvoicePayment;
use App\Repository\Accounting\LogRepository;
use App\Repository\Client\ProviderRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Provider\InvoicePaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Provider\InvoiceCoRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class InvoicePaymentManager
{
    private $em;
    /** @var User */
    private $user;
    private $invoicePaymentRepository;
    private $invoiceCoRepository;
    private $providerRepository;
    private $treasuryRepository;
    private $logRepository;

    public function __construct(
        EntityManagerInterface $em,
        InvoiceCoRepository $invoiceCoRepository,
        TokenStorageInterface $tokenStorage,
        InvoicePaymentRepository $invoicePaymentRepository,
        ProviderRepository $providerRepository,
        TreasuryRepository $treasuryRepository,
        LogRepository $logRepository
    ) {
        $this->em = $em;
        $this->invoiceCoRepository = $invoiceCoRepository;
        $this->invoicePaymentRepository = $invoicePaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
            $this->providerRepository = $providerRepository;
        }
        $this->treasuryRepository = $treasuryRepository;
        $this->logRepository = $logRepository;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return InvoicePayment
     */
    public function create(object $data, Agency $agency): InvoicePayment
    {
        $this->checkRequirements($data, $agency);
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        $invoiceCo = $this->invoiceCoRepository->findOneByUuid($data->invoice);
        $invoicePayment = new InvoicePayment();
        $invoicePayment
            ->setAgency($agency)
            ->setInvoice($invoiceCo)
            ->setProvider($invoiceCo->getProvider())
            ->setTreasury($treasury);
        $invoicePayment
            ->setMode(InvoicePayment::MODE[$data->mode])
            ->setMontant($data->montant)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(InvoicePayment::EFFECTUE[$data->effectue]);

        if (isset($data->tiers) && $data->tiers !== null) {
            $invoicePayment->setTiers($data->tiers);
        }

        if (isset($data->source) && $data->source !== null) {
            $invoicePayment->setSource($data->source);
        }

        if (isset($data->numero) && $data->numero !== null) {
            $invoicePayment->setNumero($data->numero);
        }
        $this->createAccountingOperation($invoicePayment, $invoicePayment->getAgency());
        $this->em->persist($invoiceCo);
        $this->em->persist($invoicePayment);
        return $invoicePayment;
    }

    /**
     * @param object $data
     * @param InvoicePayment $invoicePayment
     * @return void
     */
    public function add(object $data, InvoicePayment $invoicePayment)
    {
        $invoiceCo = $this->invoiceCoRepository->findOneByUuid($data->invoice);

        $invoicePayment
            ->setMode(InvoicePayment::MODE[$data->mode])
            ->setMontant($data->montant)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(InvoicePayment::EFFECTUE[$data->effectue])
        ;

        if (isset($data->tiers) && $data->tiers !== null) {
            $invoicePayment->setTiers($data->tiers);
        }

        if (isset($data->source) && $data->source !== null) {
            $invoicePayment->setSource($data->source);
        }

        if (isset($data->numero) && $data->numero !== null) {
            $invoicePayment->setNumero($data->numero);
        }
    }

    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return InvoicePayment
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        /** @var InvoicePayment $invoiceCo */
        $invoicePayment = $this->invoicePaymentRepository->findOneByUuid($uuid);
        if (!$invoicePayment) {
            throw new ExceptionApi('Payement introuvable');
        }
        $this->add($data, $invoicePayment);
        $this->em->persist($invoicePayment);
        $this->em->flush();
        return $invoicePayment;
    }

    /**
     * @param string $uuid
     * @param Agency $agency
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        /** @var InvoicePayment $invoicePayment */
        $invoicePayment = $this->invoicePaymentRepository->findOneByUuid($uuid);
        if (!$invoicePayment) {
            throw new ExceptionApi('Payement introuvable');
        }
        
        $this->em->remove($invoicePayment);
        $this->em->flush();
    }

    public function validate($uuid, $agency)
    {        
        $invoicePayment = $this->invoicePaymentRepository->findOneByUuid($uuid);

        if ($invoicePayment->getEtat() !== InvoicePayment::ETAT['VALIDE']) {

            $invoicePayment->setEtat(InvoicePayment::ETAT['VALIDE']);

            $this->createAccountingOperation($invoicePayment, $agency);

            $this->em->persist($invoicePayment);
            $this->em->flush();
            return $invoicePayment;
        }else {
            throw new ExceptionApi("Ce paiement a été déjà validé.", 
            ["msg" => "Ce paiement a été déjà validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function updateLog(object $data, Agency $agency) {
        if (!isset($data->uuid)) {
            throw new ExceptionApi("Vous n'êtes pas autorisé a effectuer cette action.",
                ['msg' => "Vous n'êtes pas autorisé a effectuer cette action."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!isset($data->log)) {
            throw new ExceptionApi("Vous n'êtes pas autorisé a effectuer cette action.",
                ['msg' => "Vous n'êtes pas autorisé a effectuer cette action."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $invoicePayment = $this->invoicePaymentRepository->findOneByUuid($data->uuid);

        if (!$invoicePayment) {
            throw new ExceptionApi("Ce paiement est introuvable.",
                ['msg' => "Ce paiement est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $log = $this->logRepository->findOneByUuid($data->log);

        if (!$log) {
            throw new ExceptionApi("Ce journal comptable est introuvable.",
                ['msg' => "Ce journal comptable est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $invoicePayment->setLog($log);
        $this->em->persist($invoicePayment);
        $this->em->flush();

        return $invoicePayment;
    }

    public function createAccountingOperation($invoicePayment, $agency) {
        $provider = $invoicePayment->getProvider();
        $treasury = $invoicePayment->getTreasury();

        $creditedAccount = $provider->getAccount() ? $provider->getAccount() : null;
        $auxiliaryC = $provider->getAuxiliary() ? $provider->getAuxiliary() : null;
        $debitedAccount = $treasury->getAccount() ? $treasury->getAccount() : null;
        $auxiliaryD = $treasury->getAuxiliary() ? $treasury->getAuxiliary() : null;
        
        $log = $invoicePayment->getLog();

        // if ($creditedAccount && $debitedAccount && $log) {
            $operationC = new Operation();
            $operationD = new Operation();
            $operationC
                ->setCreditedAccount($creditedAccount)
                ->setCreditedAmount($invoicePayment->getMontant())
                ->setLog($log)
                ->setDateOp($invoicePayment->getDate())
                ->setLibelle($invoicePayment->getInvoice()->getLibelle())
                ->setMode($invoicePayment->getMode())
                ->setAuxiliaryC($auxiliaryC)
                ->setAgency($agency)
                ->setTrustee($treasury->getTrustee())
            ;
            $operationD
                ->setDebitedAccount($debitedAccount)
                ->setDebitedAmount($invoicePayment->getMontant())
                ->setLog($log)
                ->setDateOp($invoicePayment->getDate())
                ->setLibelle($invoicePayment->getInvoice()->getLibelle())
                ->setMode($invoicePayment->getMode())
                ->setAuxiliaryD($auxiliaryD)
                ->setAgency($agency)
                ->setTrustee($treasury->getTrustee())
            ;
    
            $this->em->persist($operationC);
            $this->em->persist($operationD);
        // }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
