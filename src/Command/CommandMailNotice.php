<?php

namespace App\Command;

use App\Entity\Client\Notice;
use App\Sms\TenantSms;
use App\Mailing\TenantMailing;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\NoticeRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandMailNotice extends Command
{
    private $em;
    private $tenantMailing;
    public $tenantSms;
    public $noticeRepository;
    private $agencyRepository;
    protected static $defaultName = 'z:s:n';
    public function __construct(
        TenantMailing $tenantMailing,
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->tenantMailing = $tenantMailing;
        $this->tenantSms = $tenantSms;
        $this->noticeRepository = $noticeRepository;
        $this->agencyRepository = $agencyRepository;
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
        $output->writeln("Envoi des avis par mail...");
        $this->command();
        $output->writeln("L'envoi des avis s'est déroulé avec succès.");
        return Command::SUCCESS;
    }

    public function command()
    {
        $agency = $this->agencyRepository->find(102);
        $notices =  $this->noticeRepository->findBy([
            'agency' => $agency,
            'libelle' => "Avis d'écheance du mois de février 2024"
        ]);
        dump(count($notices));
        if ($notices && count($notices) > 0) {
            foreach ($notices as $notice) {
                /**
                 * @var Notice
                 */
                $n = $notice;
                $mail = $notice->getContract()->getTenant()->getEmail();
                dump($mail);
                if ($mail) {
                    $this->tenantMailing->notice($n);
                }
            }
        }
        dd("MAILS ENVOYÉS");
    }
}
