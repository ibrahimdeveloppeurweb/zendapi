<?php

namespace App\Command;

use App\Entity\Client\GroupedContract;
use App\Manager\Extra\NewGenerationManager;
use App\Repository\Client\GroupedContractRepository;
use App\Sms\TenantSms;
use App\Entity\Client\Contract;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;


class CommandNoticeGrouped extends Command
{
    private $em;
    public $tenantSms;
    public $noticeRepository;
    private $agencyRepository;
    private $generationManager;
    private $settingRepository;
    private $contractRepository;
    protected static $defaultName = 'z:g:n:g';
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        NewGenerationManager $generationManager,
        GroupedContractRepository $contractRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->tenantSms = $tenantSms;
        $this->noticeRepository = $noticeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->generationManager = $generationManager;
        $this->contractRepository = $contractRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return integer
     */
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
        $agency = $this->agencyRepository->find(251);
        // $agencies = $this->agencyRepository->findAll();
        // foreach ($agencies as $agency) {
            // if ($agency->getId() === 20) {
                /**
                 * Verifions letat de toutes la facture
                 * recuperons tous les factures impayes
                 */
                /** @var Setting $setting */
                $setting = $this->settingRepository->findDateGLast();//Derniere date de generation du mois
                $dateLast = new \DateTime(date($setting->getDateG(). '-'  . 'm-Y'));
                $invoices = \json_decode(json_encode($this->generationManager->checkInvoiceImpayeForGroupedContract($agency)));
                // $invoices = \json_decode(json_encode($this->generationManager->checkInvoiceImpaye(null)));
        
                $totalInvoices = count($invoices);
                $batchSize = 10;
                $totalBatches = ceil($totalInvoices / $batchSize);
        
                $io->progressStart($totalInvoices);
                for ($batchNumber = 0; $batchNumber < $totalBatches; $batchNumber++) {
                    $offset = $batchNumber * $batchSize;
                    $invoiceBatch = array_slice($invoices, $offset, $batchSize);
        
                    foreach ($invoiceBatch as $item) {
                        /** @var GroupedContract $contract */
                        $contract = $this->contractRepository->findOneByUuid($item->contract);
                        $agency = $contract->getAgency();
                        /** @var \DateTime $avisLast */
                        $avisLast = $this->noticeRepository->findLastNoticeDateForGroupedContract($contract, $agency); // Recupere la date du dernier avis echeance genere pour un contract
                        $dateL = new \DateTime((new \DateTime('now'))->format($contract->getLimite() . "-m-Y")); //Date limite de paiement du loyer dans le contrat
                        /**
                         * La date "dateLast" correspond a la derniere date a laquelle la tâche cron devais passer a fin de
                         * générer les derniers avis d'echeance pour le mois courant
                         */
                        // Ici on verifie si cette date est supperieur a la date limite de paiement defini selon le contrat du locataire
                        if($dateLast && $dateLast > $dateL){
                            // Ici on verifie s'il deja eu au moins un avis d'echeance genere pour ce contrat
                            if($avisLast){
                                $dateG = ($dateLast > $avisLast) ? $dateL->modify('+1 month') : $dateL;
                            } else {
                                $dateG = $dateL->modify('+1 month');
                            }
                        } else {
                            $dateG = $dateL->modify('+1 month');
                        }
                        if ($contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']) {
                            $date = new \DateTime('01' . '-' . $dateG->format('m-Y'));
                            $this->generationManager->avisG($item, $date, 'AUTO', $contract, $agency);
                            $this->em->flush();
                        }
                    }
        
                    $this->em->clear();
                    $io->progressAdvance(count($invoiceBatch));
                }
        
                $io->progressFinish();
        //     }
        // }
    }
}
