<?php

namespace App\Command;

use App\Sms\TenantSms;
use App\Utils\Constants;
use App\Entity\Client\Contract;
use App\Entity\Client\OptionNotice;
use App\Manager\Extra\GenerationManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\PenalityRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandNormaliseNotice extends Command
{
    private $em;
    public $tenantSms;
    public $noticeRepository;
    private $agencyRepository;
    private $generationManager;
    private $settingRepository;
    private $penaliteRepository;
    protected static $defaultName = 'z:g:n:n';
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        GenerationManager $generationManager,
        PenalityRepository $penaliteRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->tenantSms = $tenantSms;
        $this->noticeRepository = $noticeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->generationManager = $generationManager;
        $this->penaliteRepository = $penaliteRepository;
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
        $output->writeln("Génération des avis...");
        $this->command();
        $output->writeln("La génération des avis s'est déroulé avec succès.");
        return Command::SUCCESS;
    }

    public function command()
    {
        $notice = $this->noticeRepository->findOneById(270088);
        $penalite = $this->penaliteRepository->findOneById(40457);
        $opt = new OptionNotice();
        $opt
            ->setType(OptionNotice::TYPE['OPTION'])
            ->setLibelle($penalite->getInvoice()->getLibelle())
            ->setMois($penalite->getInvoice()->getLibelle())
            ->setInvoice($penalite->getInvoice())
            ->setMontant($penalite->getInvoice()->getMontant())
            ->setAgency($penalite->getAgency())
            ->setQte(1)
            ->setPaye($penalite->getInvoice()->getPaye())
            ->setImpaye($penalite->getInvoice()->getImpaye())
            ->setNotice($notice)
        ;
        $this->em->persist($opt);
        $notice->setMontant($notice->getMontant() + $penalite->getInvoice()->getImpaye());
        $this->em->flush();

    }
}

