<?php

namespace App\Command;

use App\Sms\TenantSms;
use App\Mailing\TenantMailing;
use App\Entity\Client\Invoice;
use App\Manager\Client\ContractManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandInvoice extends Command
{
    public $em;
    public $tenantSms;
    private $tenantMailing;
    private $contractManager;
    private $invoiceRepository;
    private $contractRepository;
    protected static $defaultName = 'z:g:i';
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        ContractManager $contractManager,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->contractManager = $contractManager;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
    }


    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("La mise a jours de l'etat des factures en cours");
        //on recupere toutes les contrats des agences actif
        $contracts = $this->contractRepository->findByAgencyActif(null);
        foreach ($contracts as $contract) {
            // listes des factures non solde en fonction d'un contrat
            $invoices = $this->invoiceRepository->findByContratTypeRent($contract, Invoice::ETAT['ATTENTE']);
            foreach ($invoices as $invoice) {
                $etat = $this->contractManager->etat($invoice->getEcheance());
                if ($etat === Invoice::ETAT['IMPAYE']) {
                    $invoice->setEtat(Invoice::ETAT['IMPAYE']);
                    $this->em->persist($invoice);
                    $this->em->flush();
                    //Envoi d'SMS et MAIL
                    $this->tenantMailing->unPaidRent($invoice);
                    $this->tenantSms->unPaidRent($invoice);
                }
            }
        }
        $output->writeln("La mise a jours de l'etat des factures avec succès");
        return Command::SUCCESS;
    }
}
