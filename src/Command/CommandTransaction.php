<?php

namespace App\Command;

use App\Billing\AgencyBilling;
use App\Billing\TenantBilling;
use App\Billing\CustomerBilling;
use App\Services\BillingService;
use App\Entity\Billing\Transaction;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use App\Repository\Billing\TransactionRepository;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandTransaction extends Command
{
    private $em;
    private $tenantBilling;
    private $agencyBilling;
    private $billingService;
    private $customerBilling;
    private $transactionRepository;
    protected static $defaultName = 'z:g:t:s';
    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        TenantBilling $tenantBilling,
        AgencyBilling $agencyBilling,
        BillingService $billingService,
        CustomerBilling $customerBilling,
        TransactionRepository $transactionRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->tenantBilling = $tenantBilling;
        $this->agencyBilling = $agencyBilling;
        $this->billingService = $billingService;
        $this->customerBilling = $customerBilling;
        $this->transactionRepository = $transactionRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Récupération des status des transactions en cours");
        $transactions = $this->transactionRepository->findByRefStatut(Transaction::STATUS['PROCESSING'], Transaction::REVERSE['NON']);
        if ($transactions && count($transactions) > 0) {
            foreach ($transactions as $transaction) {
                $request = json_decode(json_encode([
                    "transactionId" => $transaction->getReference(),
                    "operator" => $transaction->getOperator()
                ]));
                $data = $this->billingService->retrieveCheckout($request);
                
                if ($data && $transaction->getConcern() === Transaction::CONCERN['TENANT'] && $transaction->getType() === Transaction::TYPE['PAYMENT']) {
                    $this->tenantBilling->payment($data);
                }

                if ($data && $transaction->getConcern() === Transaction::CONCERN['CLIENT'] && $transaction->getType() === Transaction::TYPE['PAYMENT_CUSTOMER']) {
                    $this->customerBilling->payment($data);
                }

                if ($data && $transaction->getConcern() === Transaction::CONCERN['AGENCY'] && $transaction->getType() === Transaction::TYPE['PAYMENT_BILL']) {
                    $this->agencyBilling->payment($data);
                }

                $this->em->persist($transaction);
            }
            $this->em->flush();
        }
        $output->writeln("La MAJ des status des transactions s'est déroulée avec succès");
        return Command::SUCCESS;
    }
}
