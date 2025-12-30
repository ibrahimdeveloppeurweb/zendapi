<?php

namespace App\Command;

use App\Services\RepaymentNotificationService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class GenerateRepaymentNotificationsCommand extends Command
{
    protected static $defaultName = 'app:generate-repayment-notifications';
    protected static $defaultDescription = 'Générer les notifications de reversement pour les mandats actifs';

    private RepaymentNotificationService $notificationService;

    public function __construct(RepaymentNotificationService $notificationService)
    {
        parent::__construct();
        $this->notificationService = $notificationService;
    }

    protected function configure(): void
    {
        $this->setDescription(self::$defaultDescription)
            ->setHelp('Cette commande génère automatiquement les notifications de reversement pour tous les mandats actifs. Elle doit être exécutée quotidiennement via cron.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $io->title('Génération des notifications de reversement');
        $io->text('Début du traitement...');

        try {
            $stats = $this->notificationService->generateNotifications();

            $io->success('Notifications générées avec succès !');
            $io->table(
                ['Type', 'Nombre'],
                [
                    ['Rappels (3 jours avant)', $stats['reminders']],
                    ['Retards', $stats['overdue']],
                    ['Erreurs', $stats['errors']]
                ]
            );

            // Nettoyer les anciennes notifications
            $io->text('Nettoyage des anciennes notifications...');
            $cleaned = $this->notificationService->cleanOldNotifications();
            $io->text(sprintf('%d anciennes notifications supprimées', $cleaned));

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors de la génération des notifications: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
