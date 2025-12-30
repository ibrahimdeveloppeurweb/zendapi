<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class CommandTestMail extends Command
{
    private $container;
    private $mailingManager;
    protected static $defaultName = 'z:g:test:mail';

    public function __construct(
        ContainerInterface $container,
        MailerInterface $mailingManager
    )
    {
        parent::__construct();
        $this->container = $container;
        $this->mailingManager = $mailingManager;

    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Envoi de mail test');
        $progressBar = $io->createProgressBar(1);
        $email = new Email();
        $sender = $_ENV['MAILER_SENDER'];
        $email->from($sender);
        $email->to('jacquesrollins.a@gmail.com');
        $email->subject("TEST D'ENVOI DE MAILS");
        $email->text('Ceci est un test d\'envoi de mails.');
        try {
            $this->mailingManager->send($email);
        } catch (TransportException $e) {
            dd($e->getMessage());
        }
        $progressBar->finish();
        $io->success('Le mail test a été envoyé avec succès.');

        return Command::SUCCESS;
    }
}