<?php

namespace App\Command;

use App\Repository\Client\MandateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ConfigureTestMandatesCommand extends Command
{
    protected static $defaultName = 'app:configure-test-mandates';
    protected static $defaultDescription = 'Configure 100 mandats avec des dates variées pour tester les notifications';

    private EntityManagerInterface $em;
    private MandateRepository $mandateRepository;

    public function __construct(EntityManagerInterface $em, MandateRepository $mandateRepository)
    {
        parent::__construct();
        $this->em = $em;
        $this->mandateRepository = $mandateRepository;
    }

    protected function configure(): void
    {
        $this
            ->setDescription(self::$defaultDescription)
            ->setHelp('Cette commande configure 100 mandats avec différentes dates de reversement pour générer immédiatement des notifications de test')
            ->addOption('count', 'c', InputOption::VALUE_REQUIRED, 'Nombre de mandats à configurer', 100);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $count = (int) $input->getOption('count');
        
        $io->title('Configuration de Mandats pour Tests de Notifications');

        $today = new \DateTime();
        $currentDay = (int) $today->format('d');

        $io->text(sprintf('Date du jour : %s (jour %d)', $today->format('d/m/Y'), $currentDay));

        // Stratégie : Répartir les mandats sur différents jours
        // pour avoir un mix de notifications OVERDUE et REMINDER
        $strategies = [
            // Jours passés (généreront des OVERDUE)
            ['day' => 5, 'count' => 20, 'type' => 'OVERDUE', 'description' => 'Retard de ' . ($currentDay - 5) . ' jours'],
            ['day' => 10, 'count' => 20, 'type' => 'OVERDUE', 'description' => 'Retard de ' . ($currentDay - 10) . ' jours'],
            ['day' => 15, 'count' => 15, 'type' => 'OVERDUE', 'description' => 'Retard de ' . ($currentDay - 15) . ' jours'],
            
            // Jour dans 3 jours (générera des REMINDER)
            ['day' => $currentDay + 3, 'count' => 20, 'type' => 'REMINDER', 'description' => 'Rappel dans 3 jours'],
            
            // Autres jours futurs
            ['day' => $currentDay + 5, 'count' => 15, 'type' => 'FUTURE', 'description' => 'Dans 5 jours'],
            ['day' => $currentDay + 10, 'count' => 10, 'type' => 'FUTURE', 'description' => 'Dans 10 jours'],
        ];

        // Trouver les mandats non configurés
        $availableMandates = $this->mandateRepository->createQueryBuilder('m')
            ->andWhere('m.type = :type')
            ->andWhere('m.etat = :etat')
            ->andWhere('(m.limiteR IS NULL OR m.limiteR = 0)')
            ->setParameter('type', 'LOCATION')
            ->setParameter('etat', 'VALIDE')
            ->getQuery()
            ->getResult();

        $totalAvailable = count($availableMandates);
        $io->text(sprintf('Mandats disponibles : %d', $totalAvailable));

        if ($totalAvailable < $count) {
            $io->warning(sprintf('Seulement %d mandats disponibles (demandés: %d)', $totalAvailable, $count));
            $count = $totalAvailable;
        }

        if ($count === 0) {
            $io->error('Aucun mandat disponible à configurer !');
            return Command::FAILURE;
        }

        // Afficher la stratégie
        $io->section('Stratégie de configuration');
        $table = [];
        $totalToConfig = 0;
        foreach ($strategies as $strategy) {
            $strategyCount = min($strategy['count'], $count - $totalToConfig);
            if ($strategyCount > 0) {
                $table[] = [
                    $strategy['day'],
                    $strategy['type'],
                    $strategyCount,
                    $strategy['description']
                ];
                $totalToConfig += $strategyCount;
            }
            if ($totalToConfig >= $count) {
                break;
            }
        }
        $io->table(['Jour', 'Type notif', 'Nombre', 'Description'], $table);

        // Confirmation
        if (!$io->confirm(sprintf('Configurer %d mandats avec cette répartition ?', $totalToConfig), true)) {
            $io->warning('Opération annulée');
            return Command::SUCCESS;
        }

        // Configuration
        $io->section('Configuration en cours...');
        $configured = 0;
        $mandateIndex = 0;

        foreach ($strategies as $strategy) {
            if ($configured >= $count) {
                break;
            }

            $strategyCount = min($strategy['count'], $count - $configured);
            
            for ($i = 0; $i < $strategyCount && $mandateIndex < count($availableMandates); $i++) {
                $mandate = $availableMandates[$mandateIndex];
                
                // Ajuster le jour si > 31 ou < 1
                $day = $strategy['day'];
                if ($day > 31) {
                    $day = 31;
                } elseif ($day < 1) {
                    $day = 1;
                }
                
                $mandate->setLimiteR($day);
                $mandate->setPeriodiciteR('MENSUEL');
                
                $configured++;
                $mandateIndex++;
                
                // Flush par batch
                if ($configured % 50 === 0) {
                    $this->em->flush();
                }
            }
            
            $io->text(sprintf('✓ %d mandats configurés pour le jour %d (%s)', $strategyCount, $strategy['day'], $strategy['type']));
        }

        // Flush final
        $this->em->flush();

        $io->success(sprintf('%d mandats configurés avec succès !', $configured));

        // Analyse du résultat attendu
        $io->section('Résultat attendu');
        
        $overdueCount = 0;
        $reminderCount = 0;
        $futureCount = 0;
        
        foreach ($strategies as $strategy) {
            $strategyCount = min($strategy['count'], $count);
            switch ($strategy['type']) {
                case 'OVERDUE':
                    $overdueCount += $strategyCount;
                    break;
                case 'REMINDER':
                    $reminderCount += $strategyCount;
                    break;
                case 'FUTURE':
                    $futureCount += $strategyCount;
                    break;
            }
        }

        $io->listing([
            sprintf('Notifications OVERDUE attendues : ~%d', $overdueCount),
            sprintf('Notifications REMINDER attendues : ~%d', $reminderCount),
            sprintf('Pas de notification pour : ~%d (trop dans le futur)', $futureCount)
        ]);

        $io->note([
            'Prochaine étape : Exécutez la commande de génération',
            'php bin/console app:generate-repayment-notifications'
        ]);

        return Command::SUCCESS;
    }
}
