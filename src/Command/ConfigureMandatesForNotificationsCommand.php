<?php

namespace App\Command;

use App\Entity\Client\Mandate;
use App\Repository\Client\MandateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Question\ConfirmationQuestion;

class ConfigureMandatesForNotificationsCommand extends Command
{
    protected static $defaultName = 'app:configure-mandates-notifications';
    protected static $defaultDescription = 'Configure les mandats pour activer les notifications de reversement';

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
            ->setHelp('Cette commande configure automatiquement les champs limiteR et periodiciteR pour tous les mandats LOCATION VALIDES')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Simuler sans modifier la base de données')
            ->addOption('default-day', null, InputOption::VALUE_REQUIRED, 'Jour par défaut pour le reversement (1-31)', 5)
            ->addOption('default-periodicity', null, InputOption::VALUE_REQUIRED, 'Périodicité par défaut (MENSUEL, TRIMESTRIEL, SEMESTRIEL, ANNUEL)', 'MENSUEL');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $dryRun = $input->getOption('dry-run');
        $defaultDay = (int) $input->getOption('default-day');
        $defaultPeriodicity = $input->getOption('default-periodicity');

        // Validation
        if ($defaultDay < 1 || $defaultDay > 31) {
            $io->error('Le jour doit être entre 1 et 31');
            return Command::FAILURE;
        }

        $validPeriodicities = ['MENSUEL', 'TRIMESTRIEL', 'SEMESTRIEL', 'ANNUEL'];
        if (!in_array($defaultPeriodicity, $validPeriodicities)) {
            $io->error(sprintf('La périodicité doit être : %s', implode(', ', $validPeriodicities)));
            return Command::FAILURE;
        }

        $io->title('Configuration des Mandats pour les Notifications');

        if ($dryRun) {
            $io->warning('MODE SIMULATION (dry-run) - Aucune modification ne sera effectuée');
        }

        // Trouver les mandats à configurer
        $mandatesNeedingConfig = $this->mandateRepository->createQueryBuilder('m')
            ->andWhere('m.type = :type')
            ->andWhere('m.etat = :etat')
            ->andWhere('(m.limiteR IS NULL OR m.limiteR = 0 OR m.periodiciteR IS NULL)')
            ->setParameter('type', 'LOCATION')
            ->setParameter('etat', 'VALIDE')
            ->getQuery()
            ->getResult();

        $total = count($mandatesNeedingConfig);

        if ($total === 0) {
            $io->success('Tous les mandats sont déjà configurés !');
            return Command::SUCCESS;
        }

        $io->section(sprintf('Mandats à configurer : %d', $total));
        $io->table(
            ['Paramètre', 'Valeur'],
            [
                ['Jour de reversement par défaut', $defaultDay],
                ['Périodicité par défaut', $defaultPeriodicity]
            ]
        );

        // Analyser les mandats
        $withoutLimiteR = 0;
        $withoutPeriodiciteR = 0;
        $withoutBoth = 0;

        foreach ($mandatesNeedingConfig as $mandate) {
            $hasLimiteR = $mandate->getLimiteR() && $mandate->getLimiteR() > 0;
            $hasPeriodiciteR = $mandate->getPeriodiciteR() !== null;

            if (!$hasLimiteR && !$hasPeriodiciteR) {
                $withoutBoth++;
            } elseif (!$hasLimiteR) {
                $withoutLimiteR++;
            } elseif (!$hasPeriodiciteR) {
                $withoutPeriodiciteR++;
            }
        }

        $io->text([
            sprintf('Sans limiteR : %d', $withoutLimiteR + $withoutBoth),
            sprintf('Sans periodiciteR : %d', $withoutPeriodiciteR + $withoutBoth),
            sprintf('Sans les deux : %d', $withoutBoth)
        ]);

        // Demander confirmation si ce n'est pas un dry-run
        if (!$dryRun) {
            $helper = $this->getHelper('question');
            $question = new ConfirmationQuestion(
                sprintf('Voulez-vous configurer ces %d mandats ? (y/n) ', $total),
                false
            );

            if (!$helper->ask($input, $output, $question)) {
                $io->warning('Opération annulée');
                return Command::SUCCESS;
            }
        }

        // Configuration
        $io->section('Configuration en cours...');
        $io->progressStart($total);

        $configured = 0;
        $errors = 0;
        $batchSize = 50;

        foreach ($mandatesNeedingConfig as $i => $mandate) {
            try {
                $updated = false;

                // Configurer limiteR si nécessaire
                if (!$mandate->getLimiteR() || $mandate->getLimiteR() === 0) {
                    if (!$dryRun) {
                        $mandate->setLimiteR($defaultDay);
                    }
                    $updated = true;
                }

                // Configurer periodiciteR si nécessaire
                if (!$mandate->getPeriodiciteR()) {
                    if (!$dryRun) {
                        $mandate->setPeriodiciteR($defaultPeriodicity);
                    }
                    $updated = true;
                }

                if ($updated) {
                    $configured++;
                }

                // Flush par batch pour optimiser
                if (!$dryRun && ($i % $batchSize) === 0) {
                    $this->em->flush();
                    $this->em->clear();
                }

                $io->progressAdvance();

            } catch (\Exception $e) {
                $errors++;
                $io->error(sprintf('Erreur pour le mandat #%d : %s', $mandate->getId(), $e->getMessage()));
            }
        }

        // Flush final
        if (!$dryRun) {
            $this->em->flush();
            $this->em->clear();
        }

        $io->progressFinish();

        // Résultats
        $io->newLine(2);
        if ($dryRun) {
            $io->success(sprintf(
                'SIMULATION : %d mandats seraient configurés (0 erreurs)',
                $configured
            ));
            $io->text('Exécutez la commande sans --dry-run pour appliquer les modifications');
        } else {
            if ($errors === 0) {
                $io->success(sprintf(
                    '✅ %d mandats configurés avec succès !',
                    $configured
                ));
            } else {
                $io->warning(sprintf(
                    '%d mandats configurés, %d erreurs',
                    $configured,
                    $errors
                ));
            }
        }

        // Vérification
        $io->section('Vérification finale');
        $stillNeedingConfig = $this->mandateRepository->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.type = :type')
            ->andWhere('m.etat = :etat')
            ->andWhere('(m.limiteR IS NULL OR m.limiteR = 0 OR m.periodiciteR IS NULL)')
            ->setParameter('type', 'LOCATION')
            ->setParameter('etat', 'VALIDE')
            ->getQuery()
            ->getSingleScalarResult();

        $fullyConfigured = $this->mandateRepository->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.type = :type')
            ->andWhere('m.etat = :etat')
            ->andWhere('m.limiteR > 0')
            ->andWhere('m.periodiciteR IS NOT NULL')
            ->andWhere('m.dateD IS NOT NULL')
            ->setParameter('type', 'LOCATION')
            ->setParameter('etat', 'VALIDE')
            ->getQuery()
            ->getSingleScalarResult();

        if (!$dryRun) {
            $io->table(
                ['Statut', 'Nombre'],
                [
                    ['Mandats configurés (complets)', $fullyConfigured],
                    ['Mandats encore à configurer', $stillNeedingConfig]
                ]
            );

            if ($stillNeedingConfig == 0) {
                $io->success('Tous les mandats sont maintenant configurés !');
                $io->text('Vous pouvez exécuter : php bin/console app:generate-repayment-notifications');
            }
        }

        return Command::SUCCESS;
    }
}
