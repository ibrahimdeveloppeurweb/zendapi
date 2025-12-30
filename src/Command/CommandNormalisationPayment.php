<?php

namespace App\Command;

use App\Entity\Client\Payment;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\PaymentRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandNormalisationPayment extends Command
{
    private $em;
    private $paymentRepository;
    protected static $defaultName = 'z:g:n:p';
    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        EntityManagerInterface $em,
        PaymentRepository $paymentRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->paymentRepository = $paymentRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Récupération des payments");
        $payments = $this->paymentRepository->findAll();
        foreach ($payments as $payment) {
            $payment->setAnnuler(Payment::ANNULER["NON"]);
            $this->em->persist($payment);
        }
        $this->em->flush();
        $output->writeln("La MAJ des etat des payments s'est déroulée avec succès");
        return Command::SUCCESS;
    }
}
