<?php

namespace App\Command;

use App\Repository\Client\RepaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class AnalyzeRepaymentPatternsCommand extends Command
{
    protected static $defaultName = 'app:analyze-repayment-patterns';
    protected static $defaultDescription = 'Analyse les reversements existants pour déterminer les patterns de dates';

    private RepaymentRepository $repaymentRepository;
    private EntityManagerInterface $em;

    public function __construct(RepaymentRepository $repaymentRepository, EntityManagerInterface $em)
    {
        parent::__construct();
        $this->repaymentRepository = $repaymentRepository;
        $this->em = $em;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $io->title('Analyse des Patterns de Reversement');

        // Récupérer tous les reversements validés
        $repayments = $this->repaymentRepository->createQueryBuilder('r')
            ->andWhere('r.etat = :etat')
            ->andWhere('r.type = :type')
            ->andWhere('r.dateD IS NOT NULL')
            ->setParameter('etat', 'VALIDE')
            ->setParameter('type', 'LOCATION')
            ->getQuery()
            ->getResult();

        $totalRepayments = count($repayments);

        if ($totalRepayments === 0) {
            $io->warning('Aucun reversement validé trouvé pour l\'analyse');
            return Command::SUCCESS;
        }

        $io->text(sprintf('Total de reversements validés analysés : %d', $totalRepayments));
        $io->newLine();

        // Analyser les jours du mois
        $dayFrequency = [];
        $ownerDays = [];
        $agencyDays = [];

        foreach ($repayments as $repayment) {
            $dateD = $repayment->getDateD();
            if ($dateD) {
                $day = (int) $dateD->format('d');
                $dayFrequency[$day] = ($dayFrequency[$day] ?? 0) + 1;

                // Par propriétaire
                $owner = $repayment->getOwner();
                if ($owner) {
                    $ownerId = $owner->getId();
                    if (!isset($ownerDays[$ownerId])) {
                        $ownerDays[$ownerId] = [
                            'name' => $owner->getName(),
                            'days' => []
                        ];
                    }
                    $ownerDays[$ownerId]['days'][$day] = ($ownerDays[$ownerId]['days'][$day] ?? 0) + 1;
                }

                // Par agence
                $agency = $repayment->getAgency();
                if ($agency) {
                    $agencyId = $agency->getId();
                    if (!isset($agencyDays[$agencyId])) {
                        $agencyDays[$agencyId] = [
                            'name' => $agency->getName(),
                            'days' => []
                        ];
                    }
                    $agencyDays[$agencyId]['days'][$day] = ($agencyDays[$agencyId]['days'][$day] ?? 0) + 1;
                }
            }
        }

        // Trier par fréquence
        arsort($dayFrequency);

        // Afficher les jours les plus fréquents
        $io->section('Distribution des jours de reversement');
        $topDays = array_slice($dayFrequency, 0, 10, true);
        $tableData = [];
        foreach ($topDays as $day => $count) {
            $percentage = ($count / $totalRepayments) * 100;
            $tableData[] = [
                $day,
                $count,
                sprintf('%.2f%%', $percentage),
                str_repeat('█', min(50, (int)($percentage * 2)))
            ];
        }

        $io->table(
            ['Jour du mois', 'Nombre', 'Pourcentage', 'Graphique'],
            $tableData
        );

        // Jour le plus fréquent
        $mostFrequentDay = array_key_first($dayFrequency);
        $mostFrequentCount = $dayFrequency[$mostFrequentDay];
        $mostFrequentPercentage = ($mostFrequentCount / $totalRepayments) * 100;

        $io->success(sprintf(
            'Jour le plus fréquent : %d (%d reversements, %.2f%%)',
            $mostFrequentDay,
            $mostFrequentCount,
            $mostFrequentPercentage
        ));

        // Analyser la cohérence par propriétaire
        $io->section('Cohérence par propriétaire (Top 10)');
        $ownerConsistency = [];
        foreach ($ownerDays as $ownerId => $data) {
            if (count($data['days']) > 0) {
                arsort($data['days']);
                $topDay = array_key_first($data['days']);
                $topDayCount = $data['days'][$topDay];
                $totalOwnerRepayments = array_sum($data['days']);
                $consistency = ($topDayCount / $totalOwnerRepayments) * 100;
                
                $ownerConsistency[] = [
                    'name' => $data['name'],
                    'total' => $totalOwnerRepayments,
                    'preferred_day' => $topDay,
                    'consistency' => $consistency,
                    'uses_same_day' => $consistency > 80
                ];
            }
        }

        // Trier par nombre de reversements
        usort($ownerConsistency, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        $topOwners = array_slice($ownerConsistency, 0, 10);
        $consistentOwners = array_filter($ownerConsistency, function($o) {
            return $o['uses_same_day'];
        });

        $io->table(
            ['Propriétaire', 'Reversements', 'Jour préféré', 'Cohérence'],
            array_map(function($o) {
                return [
                    $o['name'],
                    $o['total'],
                    $o['preferred_day'],
                    sprintf('%.1f%% %s', $o['consistency'], $o['uses_same_day'] ? '✓' : '')
                ];
            }, $topOwners)
        );

        $io->text(sprintf(
            'Propriétaires utilisant toujours le même jour (>80%%) : %d / %d',
            count($consistentOwners),
            count($ownerConsistency)
        ));

        // Recommandations
        $io->section('💡 Recommandations');

        if ($mostFrequentPercentage > 50) {
            $io->success(sprintf(
                'Configuration recommandée : Jour %d (utilisé par plus de 50%% des reversements)',
                $mostFrequentDay
            ));
            $io->text(sprintf(
                'Commande suggérée : php bin/console app:configure-mandates-notifications --default-day=%d',
                $mostFrequentDay
            ));
        } else {
            $io->warning('Les reversements sont répartis sur plusieurs jours différents');
            
            // Proposer les 3 jours les plus fréquents
            $topThreeDays = array_slice($dayFrequency, 0, 3, true);
            $io->text('Jours les plus fréquents :');
            foreach ($topThreeDays as $day => $count) {
                $percentage = ($count / $totalRepayments) * 100;
                $io->text(sprintf('  • Jour %d : %.1f%%', $day, $percentage));
            }

            $io->newLine();
            $io->text('Options :');
            $io->listing([
                sprintf('Utiliser le jour %d comme défaut et ajuster manuellement les exceptions', $mostFrequentDay),
                'Configurer par agence si chaque agence utilise un jour différent',
                'Configurer par propriétaire pour les gros portefeuilles'
            ]);
        }

        // Analyser par agence si multiple
        if (count($agencyDays) > 1) {
            $io->section('Distribution par agence');
            
            $agencyPreferences = [];
            foreach ($agencyDays as $agencyId => $data) {
                arsort($data['days']);
                $topDay = array_key_first($data['days']);
                $topDayCount = $data['days'][$topDay];
                $totalAgencyRepayments = array_sum($data['days']);
                $consistency = ($topDayCount / $totalAgencyRepayments) * 100;
                
                $agencyPreferences[] = [
                    'name' => $data['name'],
                    'total' => $totalAgencyRepayments,
                    'preferred_day' => $topDay,
                    'consistency' => $consistency
                ];
            }

            $io->table(
                ['Agence', 'Reversements', 'Jour préféré', 'Cohérence'],
                array_map(function($a) {
                    return [
                        $a['name'],
                        $a['total'],
                        $a['preferred_day'],
                        sprintf('%.1f%%', $a['consistency'])
                    ];
                }, $agencyPreferences)
            );

            $allAgenciesUseSameDay = count(array_unique(array_column($agencyPreferences, 'preferred_day'))) === 1;
            
            if ($allAgenciesUseSameDay) {
                $io->success('Toutes les agences utilisent principalement le même jour !');
            } else {
                $io->warning('Les agences utilisent des jours différents');
                $io->text('Vous pouvez configurer par agence avec SQL :');
                foreach ($agencyPreferences as $pref) {
                    if ($pref['consistency'] > 70) {
                        $io->text(sprintf(
                            '  UPDATE mandate SET limite_r = %d WHERE agency_id = X AND ... -- %s',
                            $pref['preferred_day'],
                            $pref['name']
                        ));
                    }
                }
            }
        }

        return Command::SUCCESS;
    }
}
