<?php

namespace App\Command;

use App\Sms\TenantSms;
use App\Entity\Client\Contract;
use App\Manager\Extra\GenerationManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class NewCommandNotice extends Command
{
    private $em;
    public $tenantSms;
    public $noticeRepository;
    private $agencyRepository;
    private $generationManager;
    private $settingRepository;
    private $contractRepository;
    protected static $defaultName = 'z:g:nn';

    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        GenerationManager $generationManager,
        ContractRepository $contractRepository
    ) {
        parent::__construct();
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->noticeRepository = $noticeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->generationManager = $generationManager;
        $this->contractRepository = $contractRepository;
    }

    protected function configure(): void
    {
        $this->setDescription('Génère et stocke les avis pour chaque agence.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Génération des avis...');
        
        $this->command($io);

        $io->success("La génération des avis s'est déroulée avec succès.");
        return Command::SUCCESS;
    }

    public function command(SymfonyStyle $io)
    {
        $agencies = $this->agencyRepository->findAll();
        
        foreach ($agencies as $agency) {
            if ($agency->getId() > 39) {
                // Commentaire sur l'agence
                $io->title('/----- ' . $agency->getNom() . ' -----/');
                /** @var Setting $setting */
                $setting = $this->settingRepository->findDateGLast();
                $dateLast = new \DateTime(date($setting->getDateG(). '-'  . 'm-Y'));
                $invoices = \json_decode(json_encode($this->generationManager->checkInvoiceImpaye($agency)));
    
                $totalInvoices = count($invoices);
                $batchSize = 10;
                $totalBatches = ceil($totalInvoices / $batchSize);
    
                $io->progressStart($totalInvoices);
    
                for ($batchNumber = 0; $batchNumber < $totalBatches; $batchNumber++) {
                    $offset = $batchNumber * $batchSize;
                    $invoiceBatch = array_slice($invoices, $offset, $batchSize);
    
                    foreach ($invoiceBatch as $item) {
                        $contract = $this->contractRepository->findOneByUuid($item->contract);
                        $agency = $contract->getAgency();
                        $avisLast = $this->noticeRepository->findLastNoticeDate($contract, $agency);
    
                        $dateL = new \DateTime((new \DateTime('now'))->format($contract->getLimite() . "-m-Y"));
                        if ($dateLast > $dateL) {
                            $dateG = ($avisLast && $dateLast > $avisLast) ? $dateL->modify('+1 month') : $dateL;
                        } else {
                            $dateG = $dateL;
                        }
    
                        $date = ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER']) ? new \DateTime('now') : new \DateTime('01' . '-' . $dateG->format('m-Y'));
                        if ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']) {
                            $this->generationManager->avis($item, $date, 'AUTO', $contract, $agency);
                            $this->em->flush();
                        } elseif (
                            $contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] ||
                            $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL'] ||
                            $contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']
                        ) {
                            // Traiter les autres périodicités si nécessaire
                        }
                    }
    
                    $this->em->clear();
                    $io->progressAdvance(count($invoiceBatch));
                }
    
                $io->progressFinish();
            }

        }
    }
}