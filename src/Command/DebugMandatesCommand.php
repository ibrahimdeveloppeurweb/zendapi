<?php

namespace App\Command;

use App\Repository\Client\MandateRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class DebugMandatesCommand extends Command
{
    protected static $defaultName = 'app:debug-mandates';
    protected static $defaultDescription = 'Déboguer les mandats pour comprendre pourquoi aucune notification n\'est générée';

    private MandateRepository $mandateRepository;

    public function __construct(MandateRepository $mandateRepository)
    {
        parent::__construct();
        $this->mandateRepository = $mandateRepository;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $io->title('Diagnostic des Mandats');

        // 1. Compter tous les mandats
        $allMandates = $this->mandateRepository->findAll();
        $io->section('Vue d\'ensemble');
        $io->text(sprintf('Total de mandats: %d', count($allMandates)));

        // 2. Mandats par type
        $locationCount = 0;
        $venteCount = 0;
        foreach ($allMandates as $mandate) {
            if ($mandate->getType() === 'LOCATION') {
                $locationCount++;
            } elseif ($mandate->getType() === 'VENTE') {
                $venteCount++;
            }
        }
        $io->text(sprintf('Mandats LOCATION: %d', $locationCount));
        $io->text(sprintf('Mandats VENTE: %d', $venteCount));

        // 3. Mandats LOCATION par état
        $io->section('Mandats LOCATION par état');
        $stateCount = [];
        foreach ($allMandates as $mandate) {
            if ($mandate->getType() === 'LOCATION') {
                $state = $mandate->getEtat() ?? 'NULL';
                $stateCount[$state] = ($stateCount[$state] ?? 0) + 1;
            }
        }
        foreach ($stateCount as $state => $count) {
            $io->text(sprintf('%s: %d', $state, $count));
        }

        // 4. Mandats LOCATION VALIDES
        $validLocationMandates = $this->mandateRepository->createQueryBuilder('m')
            ->andWhere('m.type = :type')
            ->andWhere('m.etat = :etat')
            ->setParameter('type', 'LOCATION')
            ->setParameter('etat', 'VALIDE')
            ->getQuery()
            ->getResult();

        $io->section(sprintf('Mandats LOCATION VALIDES: %d', count($validLocationMandates)));

        // 5. Analyser les mandats LOCATION VALIDES
        if (count($validLocationMandates) === 0) {
            $io->error('PROBLÈME: Aucun mandat LOCATION VALIDE trouvé !');
            $io->text('Les notifications ne peuvent être générées que pour les mandats LOCATION avec état VALIDE');
            return Command::SUCCESS;
        }

        // 6. Analyser les paramètres de reversement
        $io->section('Analyse des paramètres de reversement');
        $withLimiteR = 0;
        $withoutLimiteR = 0;
        $withPeriodiciteR = 0;
        $withoutPeriodiciteR = 0;
        $withDateD = 0;
        $withoutDateD = 0;
        $completeCount = 0;

        $sampleMandates = [];
        foreach ($validLocationMandates as $mandate) {
            $limiteR = $mandate->getLimiteR();
            $periodiciteR = $mandate->getPeriodiciteR();
            $dateD = $mandate->getDateD();
            $house = $mandate->getHouse();

            if ($limiteR && $limiteR > 0) {
                $withLimiteR++;
            } else {
                $withoutLimiteR++;
            }

            if ($periodiciteR) {
                $withPeriodiciteR++;
            } else {
                $withoutPeriodiciteR++;
            }

            if ($dateD) {
                $withDateD++;
            } else {
                $withoutDateD++;
            }

            if ($limiteR && $limiteR > 0 && $periodiciteR && $dateD && $house) {
                $completeCount++;
                if (count($sampleMandates) < 5) {
                    $sampleMandates[] = [
                        'id' => $mandate->getId(),
                        'house' => $house ? $house->getNom() : 'N/A',
                        'limiteR' => $limiteR,
                        'periodiciteR' => $periodiciteR,
                        'dateD' => $dateD ? $dateD->format('Y-m-d') : 'N/A'
                    ];
                }
            }
        }

        $io->text(sprintf('Avec limiteR défini (>0): %d', $withLimiteR));
        $io->text(sprintf('Sans limiteR ou limiteR=0: %d', $withoutLimiteR));
        $io->text(sprintf('Avec periodiciteR: %d', $withPeriodiciteR));
        $io->text(sprintf('Sans periodiciteR: %d', $withoutPeriodiciteR));
        $io->text(sprintf('Avec dateD: %d', $withDateD));
        $io->text(sprintf('Sans dateD: %d', $withoutDateD));
        
        $io->newLine();
        $io->text(sprintf('✅ Mandats COMPLETS (limiteR + periodiciteR + dateD + house): %d', $completeCount));

        if ($completeCount === 0) {
            $io->error('PROBLÈME TROUVÉ: Aucun mandat n\'a tous les paramètres nécessaires !');
            $io->text('Pour générer des notifications, un mandat doit avoir:');
            $io->listing([
                'Type = LOCATION',
                'État = VALIDE',
                'limiteR > 0 (jour du mois pour le reversement)',
                'periodiciteR défini (MENSUEL, TRIMESTRIEL, etc.)',
                'dateD défini (date de début du mandat)',
                'house lié au mandat'
            ]);
        } else {
            $io->success(sprintf('%d mandat(s) peuvent générer des notifications', $completeCount));
            
            if (!empty($sampleMandates)) {
                $io->section('Exemples de mandats éligibles:');
                $io->table(
                    ['ID', 'Bien', 'Jour reversement', 'Périodicité', 'Date début'],
                    array_map(function($m) {
                        return [$m['id'], $m['house'], $m['limiteR'], $m['periodiciteR'], $m['dateD']];
                    }, $sampleMandates)
                );

                // Calculer la prochaine date pour le premier exemple
                $io->section('Test de calcul de date pour le mandat #' . $sampleMandates[0]['id']);
                $this->testDateCalculation($io, $sampleMandates[0]);
            }
        }

        return Command::SUCCESS;
    }

    private function testDateCalculation(SymfonyStyle $io, array $mandateData): void
    {
        $limiteR = $mandateData['limiteR'];
        $periodiciteR = $mandateData['periodiciteR'];
        $dateD = new \DateTime($mandateData['dateD']);
        $today = new \DateTime();
        $today->setTime(0, 0, 0);

        $io->text(sprintf('Aujourd\'hui: %s', $today->format('d/m/Y')));
        $io->text(sprintf('Jour du reversement: %d', $limiteR));
        $io->text(sprintf('Périodicité: %s', $periodiciteR));
        $io->text(sprintf('Date début mandat: %s', $dateD->format('d/m/Y')));

        // Calcul simple pour MENSUEL
        if ($periodiciteR === 'MENSUEL') {
            $currentMonth = (int)$today->format('m');
            $currentYear = (int)$today->format('Y');
            $currentDay = (int)$today->format('d');

            // Si on a dépassé le jour du mois, passer au mois suivant
            if ($currentDay > $limiteR) {
                $nextMonth = $currentMonth + 1;
                $nextYear = $currentYear;
                if ($nextMonth > 12) {
                    $nextMonth = 1;
                    $nextYear++;
                }
            } else {
                $nextMonth = $currentMonth;
                $nextYear = $currentYear;
            }

            $lastDayOfMonth = (int)(new \DateTime("$nextYear-$nextMonth-01"))->format('t');
            $day = min($limiteR, $lastDayOfMonth);

            $nextDueDate = new \DateTime("$nextYear-$nextMonth-$day");
            $nextDueDate->setTime(0, 0, 0);

            $interval = $today->diff($nextDueDate);
            $daysUntilDue = (int) $interval->format('%R%a');

            $io->text(sprintf('Prochaine date calculée: %s', $nextDueDate->format('d/m/Y')));
            $io->text(sprintf('Différence en jours: %d', $daysUntilDue));

            if ($daysUntilDue === 3) {
                $io->success('✅ Ce mandat devrait générer une notification REMINDER');
            } elseif ($daysUntilDue < 0) {
                $io->warning(sprintf('⚠️ Ce mandat devrait générer une notification OVERDUE (retard de %d jours)', abs($daysUntilDue)));
            } else {
                $io->info(sprintf('ℹ️ Pas de notification pour l\'instant (dans %d jours)', $daysUntilDue));
            }
        }
    }
}
