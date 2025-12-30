<?php

namespace App\Command;

use App\Manager\Extra\FrontSettingsManager;
use App\Repository\Admin\AgencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandSetupFrontSettings extends Command
{
    private $em;
    private $agencyRepository;
    private $frontSettingsManager;
    protected static $defaultName = 'z:g:setupfront';
    public function __construct(
        EntityManagerInterface $em,
        AgencyRepository $agencyRepository,
        FrontSettingsManager $frontSettingsManager
    ) {
        parent::__construct();
        $this->em = $em;
        $this->agencyRepository = $agencyRepository;
        $this->frontSettingsManager = $frontSettingsManager;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $agencies = $this->agencyRepository->findAll();
        foreach ($agencies as $key => $agency) {
            $this->frontSettingsManager->setupFrontSettings($agency);
        }
        $this->em->flush();
        $output->writeln("L'enregistrement des menus s'est déroulé avec succès.");
        return Command::SUCCESS;
    }
}
