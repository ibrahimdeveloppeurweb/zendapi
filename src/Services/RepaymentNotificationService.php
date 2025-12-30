<?php

namespace App\Services;

use App\Entity\Client\Mandate;
use App\Entity\Client\Repayment;
use App\Entity\Client\RepaymentNotification;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\RepaymentNotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class RepaymentNotificationService
{
    private EntityManagerInterface $em;
    private RepaymentNotificationRepository $notificationRepository;
    private MandateRepository $mandateRepository;
    private RepaymentRepository $repaymentRepository;
    private LoggerInterface $logger;

    // Nombre de jours avant la date limite pour envoyer un rappel
    private const REMINDER_DAYS_BEFORE = 3;

    public function __construct(
        EntityManagerInterface $em,
        RepaymentNotificationRepository $notificationRepository,
        MandateRepository $mandateRepository,
        RepaymentRepository $repaymentRepository,
        LoggerInterface $logger
    ) {
        $this->em = $em;
        $this->notificationRepository = $notificationRepository;
        $this->mandateRepository = $mandateRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->logger = $logger;
    }

    /**
     * Générer les notifications pour tous les mandats actifs
     * À appeler via une commande cron quotidienne
     *
     * @return array Statistiques des notifications créées
     */
    public function generateNotifications(): array
    {
        $stats = [
            'reminders' => 0,
            'overdue' => 0,
            'errors' => 0
        ];

        try {
            // Récupérer tous les mandats actifs de type LOCATION
            $mandates = $this->mandateRepository->createQueryBuilder('m')
                ->andWhere('m.type = :type')
                ->andWhere('m.etat = :etat')
                ->setParameter('type', 'LOCATION')
                ->setParameter('etat', Mandate::ETAT['VALIDE'])
                ->getQuery()
                ->getResult();

            $today = new \DateTime();
            $today->setTime(0, 0, 0);

            foreach ($mandates as $mandate) {
                try {
                    // Calculer la prochaine date de reversement
                    $nextDueDate = $this->calculateNextRepaymentDate($mandate);
                    
                    if ($nextDueDate === null) {
                        continue;
                    }

                    // Vérifier si le reversement a déjà été effectué
                    if ($this->isRepaymentDone($mandate, $nextDueDate)) {
                        continue;
                    }

                    // Calculer la différence en jours
                    $interval = $today->diff($nextDueDate);
                    $daysUntilDue = (int) $interval->format('%R%a');

                    // Cas 1: Notification de rappel (3 jours avant)
                    if ($daysUntilDue === self::REMINDER_DAYS_BEFORE) {
                        if (!$this->notificationRepository->notificationExists(
                            $mandate->getId(),
                            $nextDueDate,
                            RepaymentNotification::TYPE['REMINDER']
                        )) {
                            $this->createReminderNotification($mandate, $nextDueDate);
                            $stats['reminders']++;
                        }
                    }

                    // Cas 2: Notification de retard (après la date limite)
                    if ($daysUntilDue < 0) {
                        $daysOverdue = abs($daysUntilDue);
                        
                        // Créer ou mettre à jour la notification de retard
                        if (!$this->notificationRepository->notificationExists(
                            $mandate->getId(),
                            $nextDueDate,
                            RepaymentNotification::TYPE['OVERDUE']
                        )) {
                            $this->createOverdueNotification($mandate, $nextDueDate, $daysOverdue);
                            $stats['overdue']++;
                        } else {
                            // Mettre à jour le nombre de jours de retard
                            $this->updateOverdueNotification($mandate, $nextDueDate, $daysOverdue);
                        }
                    }

                } catch (\Exception $e) {
                    $this->logger->error('Erreur lors de la génération de notification pour le mandat ' . $mandate->getId(), [
                        'error' => $e->getMessage()
                    ]);
                    $stats['errors']++;
                }
            }

            $this->em->flush();

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la génération des notifications de reversement', [
                'error' => $e->getMessage()
            ]);
            $stats['errors']++;
        }

        return $stats;
    }

    /**
     * Calculer la prochaine date de reversement pour un mandat
     *
     * @param Mandate $mandate
     * @return \DateTime|null
     */
    private function calculateNextRepaymentDate(Mandate $mandate): ?\DateTime
    {
        $limiteR = $mandate->getLimiteR(); // Jour du mois pour le reversement
        $periodiciteR = $mandate->getPeriodiciteR();
        $dateD = $mandate->getDateD(); // Date de début du mandat

        if ($limiteR === 0 || $dateD === null) {
            return null;
        }

        $today = new \DateTime();
        $today->setTime(0, 0, 0);

        // Déterminer le mois de référence selon la périodicité
        $referenceDate = clone $today;

        switch ($periodiciteR) {
            case Mandate::PERIODICITE['MENSUEL']:
                // Si on a dépassé le jour du mois, passer au mois suivant
                if ((int)$today->format('d') > $limiteR) {
                    $referenceDate->modify('+1 month');
                }
                break;

            case Mandate::PERIODICITE['TRIMESTRIEL']:
                // Trouver le prochain trimestre
                $currentMonth = (int)$today->format('m');
                $startMonth = (int)$dateD->format('m');
                $nextQuarterMonth = $startMonth;
                
                while ($nextQuarterMonth <= $currentMonth) {
                    $nextQuarterMonth += 3;
                }
                
                $referenceDate->setDate((int)$today->format('Y'), $nextQuarterMonth, 1);
                break;

            case Mandate::PERIODICITE['SEMESTRIEL']:
                // Trouver le prochain semestre
                $currentMonth = (int)$today->format('m');
                $startMonth = (int)$dateD->format('m');
                $nextSemesterMonth = $startMonth;
                
                while ($nextSemesterMonth <= $currentMonth) {
                    $nextSemesterMonth += 6;
                }
                
                $referenceDate->setDate((int)$today->format('Y'), $nextSemesterMonth, 1);
                break;

            case Mandate::PERIODICITE['ANNUEL']:
                // Prochain anniversaire du mandat
                $yearToUse = (int)$today->format('Y');
                $mandateMonth = (int)$dateD->format('m');
                
                if ($currentMonth > $mandateMonth || 
                    ($currentMonth === $mandateMonth && (int)$today->format('d') > $limiteR)) {
                    $yearToUse++;
                }
                
                $referenceDate->setDate($yearToUse, $mandateMonth, 1);
                break;

            default:
                return null;
        }

        // Définir le jour exact
        $year = (int)$referenceDate->format('Y');
        $month = (int)$referenceDate->format('m');
        $lastDayOfMonth = (int)(new \DateTime("$year-$month-01"))->format('t');
        
        // Si le jour demandé dépasse le dernier jour du mois, prendre le dernier jour
        $day = min($limiteR, $lastDayOfMonth);
        
        $nextDueDate = new \DateTime("$year-$month-$day");
        $nextDueDate->setTime(0, 0, 0);

        return $nextDueDate;
    }

    /**
     * Vérifier si le reversement a déjà été effectué pour une date donnée
     *
     * @param Mandate $mandate
     * @param \DateTime $dueDate
     * @return bool
     */
    private function isRepaymentDone(Mandate $mandate, \DateTime $dueDate): bool
    {
        // Vérifier s'il existe un reversement validé pour cette période
        $house = $mandate->getHouse();
        if ($house === null) {
            return false;
        }

        $owner = $house->getOwner();
        if ($owner === null) {
            return false;
        }

        // Chercher un reversement validé pour ce propriétaire dans la période concernée
        $startOfMonth = clone $dueDate;
        $startOfMonth->modify('first day of this month')->setTime(0, 0, 0);
        
        $endOfMonth = clone $dueDate;
        $endOfMonth->modify('last day of this month')->setTime(23, 59, 59);

        $repayment = $this->repaymentRepository->createQueryBuilder('r')
            ->andWhere('r.owner = :owner')
            ->andWhere('r.etat = :etat')
            ->andWhere('r.dateD >= :start')
            ->andWhere('r.dateD <= :end')
            ->setParameter('owner', $owner)
            ->setParameter('etat', Repayment::ETAT['VALIDE'])
            ->setParameter('start', $startOfMonth)
            ->setParameter('end', $endOfMonth)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $repayment !== null;
    }

    /**
     * Créer une notification de rappel
     *
     * @param Mandate $mandate
     * @param \DateTime $dueDate
     */
    private function createReminderNotification(Mandate $mandate, \DateTime $dueDate): void
    {
        $house = $mandate->getHouse();
        $owner = $house->getOwner();
        $montant = $this->calculateRepaymentAmount($mandate);

        $notification = new RepaymentNotification();
        $notification->setType(RepaymentNotification::TYPE['REMINDER']);
        $notification->setStatus(RepaymentNotification::STATUS['PENDING']);
        $notification->setTitle('Rappel: Reversement à effectuer dans 3 jours');
        $notification->setMessage(sprintf(
            'Le reversement pour le bien "%s" (propriétaire: %s) d\'un montant de %s FCFA doit être effectué le %s.',
            $house->getNom(),
            $owner->getNom(),
            number_format($montant, 0, ',', ' '),
            $dueDate->format('d/m/Y')
        ));
        $notification->setRepaymentDueDate($dueDate);
        $notification->setAmount($montant);
        $notification->setMandate($mandate);
        $notification->setOwner($owner);
        $notification->setAgency($mandate->getAgency());

        $this->em->persist($notification);
    }

    /**
     * Créer une notification de retard
     *
     * @param Mandate $mandate
     * @param \DateTime $dueDate
     * @param int $daysOverdue
     */
    private function createOverdueNotification(Mandate $mandate, \DateTime $dueDate, int $daysOverdue): void
    {
        $house = $mandate->getHouse();
        $owner = $house->getOwner();
        $montant = $this->calculateRepaymentAmount($mandate);

        $notification = new RepaymentNotification();
        $notification->setType(RepaymentNotification::TYPE['OVERDUE']);
        $notification->setStatus(RepaymentNotification::STATUS['PENDING']);
        $notification->setTitle('⚠️ Reversement en retard');
        $notification->setMessage(sprintf(
            'URGENT: Le reversement pour le bien "%s" (propriétaire: %s) d\'un montant de %s FCFA est en retard de %d jour(s). Date limite: %s.',
            $house->getNom(),
            $owner->getNom(),
            number_format($montant, 0, ',', ' '),
            $daysOverdue,
            $dueDate->format('d/m/Y')
        ));
        $notification->setRepaymentDueDate($dueDate);
        $notification->setAmount($montant);
        $notification->setDaysOverdue($daysOverdue);
        $notification->setMandate($mandate);
        $notification->setOwner($owner);
        $notification->setAgency($mandate->getAgency());

        $this->em->persist($notification);
    }

    /**
     * Mettre à jour une notification de retard existante
     *
     * @param Mandate $mandate
     * @param \DateTime $dueDate
     * @param int $daysOverdue
     */
    private function updateOverdueNotification(Mandate $mandate, \DateTime $dueDate, int $daysOverdue): void
    {
        $notification = $this->notificationRepository->createQueryBuilder('n')
            ->andWhere('n.mandate = :mandate')
            ->andWhere('n.repaymentDueDate = :dueDate')
            ->andWhere('n.type = :type')
            ->setParameter('mandate', $mandate)
            ->setParameter('dueDate', $dueDate)
            ->setParameter('type', RepaymentNotification::TYPE['OVERDUE'])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($notification !== null) {
            $house = $mandate->getHouse();
            $owner = $house->getOwner();
            $montant = $this->calculateRepaymentAmount($mandate);

            $notification->setDaysOverdue($daysOverdue);
            $notification->setMessage(sprintf(
                'URGENT: Le reversement pour le bien "%s" (propriétaire: %s) d\'un montant de %s FCFA est en retard de %d jour(s). Date limite: %s.',
                $house->getNom(),
                $owner->getNom(),
                number_format($montant, 0, ',', ' '),
                $daysOverdue,
                $dueDate->format('d/m/Y')
            ));
        }
    }

    /**
     * Calculer le montant du reversement pour un mandat
     *
     * @param Mandate $mandate
     * @return float
     */
    private function calculateRepaymentAmount(Mandate $mandate): float
    {
        // Cette méthode devrait utiliser votre logique de calcul existante
        // Pour l'instant, on utilise une estimation simple
        $house = $mandate->getHouse();
        
        if ($house === null) {
            return 0;
        }

        $loyerBrut = $house->getValeurLocatives();
        $commission = $mandate->getMontantCom();

        // Montant approximatif à reverser (loyer - commission)
        return max(0, $loyerBrut - $commission);
    }

    /**
     * Marquer une notification comme lue
     *
     * @param string $uuid
     */
    public function markAsRead(string $uuid): void
    {
        $notification = $this->notificationRepository->findOneBy(['uuid' => $uuid]);
        
        if ($notification !== null) {
            $notification->setStatus(RepaymentNotification::STATUS['READ']);
            $this->em->flush();
        }
    }

    /**
     * Marquer une notification comme ignorée
     *
     * @param string $uuid
     */
    public function dismiss(string $uuid): void
    {
        $notification = $this->notificationRepository->findOneBy(['uuid' => $uuid]);
        
        if ($notification !== null) {
            $notification->setStatus(RepaymentNotification::STATUS['DISMISSED']);
            $this->em->flush();
        }
    }

    /**
     * Nettoyer les anciennes notifications
     * À appeler périodiquement
     */
    public function cleanOldNotifications(): int
    {
        return $this->notificationRepository->deleteOldReadNotifications();
    }
}
