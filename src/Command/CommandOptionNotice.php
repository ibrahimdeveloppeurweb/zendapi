<?php

namespace App\Command;

use App\Entity\Client\Contract;
use App\Entity\Client\Invoice;
use App\Entity\Client\OptionNotice;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\OptionNoticeRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\NoticeRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class CommandOptionNotice extends Command
{
    private $em;
    public $noticeRepository;
    public $optionNoticeRepository;
    public $invoiceRepository;
    private $agencyRepository;
    private $contractRepository;

    protected static $defaultName = 'z:g:on';

    public function __construct(
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        OptionNoticeRepository $optionNoticeRepository,
        AgencyRepository $agencyRepository,
        ContractRepository $contractRepository,
        InvoiceRepository $invoiceRepository
    ) {
        parent::__construct();
        $this->em = $em;
        $this->noticeRepository = $noticeRepository;
        $this->optionNoticeRepository = $optionNoticeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->$contractRepository = $contractRepository;
        $this->invoiceRepository = $invoiceRepository;
    }

    protected function configure(): void
    {
        $this->setDescription('Option Notice');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Génération des options...');
        
        $this->command($io);

        $io->success("La génération des avis s'est déroulée avec succès.");
        return Command::SUCCESS;
    }

    public function command(SymfonyStyle $io)
    {
        $invoices = $this->invoiceRepository
            ->createQueryBuilder('i')
            ->where('i.createdAt LIKE :date')
            ->setParameter('date', '2024-12-18%')
            ->andWhere('i.createBy IS NULL')
            ->andWhere('i.agency = :agencyId')
            ->setParameter('agencyId', 102)
            ->andWhere('i.deletedAt IS NULL')
            ->getQuery()
            ->getResult();
        $totalInvoices = count($invoices);
        $batchSize = 10;
        $totalBatches = ceil($totalInvoices / $batchSize);

        $io->progressStart($totalInvoices);

        for ($batchNumber = 0; $batchNumber < $totalBatches; $batchNumber++) {
            $offset = $batchNumber * $batchSize;
            $invoiceBatch = array_slice($invoices, $offset, $batchSize);

            foreach ($invoiceBatch as $invoice) {
                $rent = $invoice->getRent();
                $contract = $invoice->getContract();
                $unpaid_invoices = $this->invoiceRepository->findByContratTypeRent($contract, 'IMPAYE');
                $notice = $this->noticeRepository->findOneByRent($rent);
                if ($rent && $contract && $contract->getPeriodicite(Contract::PERIODICITE['MENSUEL']) && $notice && $unpaid_invoices && count($unpaid_invoices) > 0) {
                    dump('');
                    dump($invoice->getId() . ' -> ' . count($unpaid_invoices));
                    foreach ($unpaid_invoices as $unpaid_invoice) {
                        $etat = $this->contractManager->etat($invoice->getEcheance());
                        if ($etat === Invoice::ETAT['IMPAYE']) {
                            $invoice->setEtat(Invoice::ETAT['IMPAYE']);
                            $this->em->persist($invoice);
                            dump($unpaid_invoice->getLibelle());
                            $exists = $this->optionNoticeRepository->findOneBy([
                                'invoice' => $unpaid_invoice,
                                'notice' => $notice
                            ]);

                            if (!$exists) {
                                $optionNotice = new OptionNotice();
                                $optionNotice
                                    ->setType(OptionNotice::TYPE['OPTION'])
                                    ->setLibelle($unpaid_invoice->getLibelle())
                                    ->setMois($unpaid_invoice->getRent()->getMois())
                                    ->setInvoice($unpaid_invoice)
                                    ->setMontant($unpaid_invoice->getMontant())
                                    ->setAgency($contract->getAgency())
                                    ->setQte(1)
                                    ->setPaye($unpaid_invoice->getPaye())
                                    ->setImpaye($unpaid_invoice->getImpaye())
                                    ->setNotice($notice);
                                // $this->em->persist($optionNotice);
                            }
                        }
                    }
                    dump('');
                    // $this->em->flush();
                }
            }

            $this->em->clear();
            $io->progressAdvance(count($invoiceBatch));
        }

        $io->progressFinish();
    }
}