<?php

namespace App\Command\Test;

use App\Services\IAMService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class IAMTestCommand extends Command
{
    private $iamService;

    protected static $defaultName = 'iam:test:sms';
    public function __construct(
        IAMService $iamService
    )
    {
        parent::__construct();
        $this->iamService = $iamService;
    }

    protected function configure(): void
    {
        // ...
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Normalisation des SMS...");
        $this->iamService->sendSms('2250709296809', 'Ceci est un SMS de test depuis le serveur de ZenAPI via la nouvelle API de SMS IAM.');
        $output->writeln("Le test de notification IAM s'est déroulé avec succès");
        return Command::SUCCESS;
    }
}