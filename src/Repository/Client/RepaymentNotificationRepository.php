<?php

namespace App\Repository\Client;

use App\Entity\Client\RepaymentNotification;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RepaymentNotification>
 */
class RepaymentNotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RepaymentNotification::class);
    }

    /**
     * Récupérer toutes les notifications non lues pour une agence
     *
     * @param Agency $agency
     * @return RepaymentNotification[]
     */
    public function findUnreadByAgency(Agency $agency): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.agency = :agency')
            ->andWhere('n.status = :status')
            ->setParameter('agency', $agency)
            ->setParameter('status', RepaymentNotification::STATUS['PENDING'])
            ->orderBy('n.repaymentDueDate', 'ASC')
            ->addOrderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupérer toutes les notifications pour une agence
     *
     * @param Agency $agency
     * @param int|null $limit
     * @return RepaymentNotification[]
     */
    public function findByAgency(Agency $agency, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.agency = :agency')
            ->andWhere('n.status = :status')
            ->setParameter('agency', $agency)
            ->orderBy('n.status', 'ASC') // PENDING en premier
            ->addOrderBy('n.repaymentDueDate', 'ASC')
            ->setParameter('status', RepaymentNotification::STATUS['PENDING'])
            ->addOrderBy('n.createdAt', 'DESC');

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Récupérer les notifications en retard pour une agence
     *
     * @param Agency $agency
     * @return RepaymentNotification[]
     */
    public function findOverdueByAgency(Agency $agency): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.agency = :agency')
            ->andWhere('n.type = :type')
            ->andWhere('n.status != :dismissed')
            ->setParameter('agency', $agency)
            ->setParameter('type', RepaymentNotification::TYPE['OVERDUE'])
            ->setParameter('dismissed', RepaymentNotification::STATUS['DISMISSED'])
            ->orderBy('n.daysOverdue', 'DESC')
            ->addOrderBy('n.amount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter les notifications non lues pour une agence
     *
     * @param Agency $agency
     * @return int
     */
    public function countUnreadByAgency(Agency $agency): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('n.agency = :agency')
            ->andWhere('n.status = :status')
            ->setParameter('agency', $agency)
            ->setParameter('status', RepaymentNotification::STATUS['PENDING'])
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Récupérer les notifications pour un utilisateur spécifique
     *
     * @param User $user
     * @return RepaymentNotification[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.user = :user OR n.user IS NULL')
            ->andWhere('n.agency = :agency')
            ->setParameter('user', $user)
            ->setParameter('agency', $user->getAgency())
            ->orderBy('n.status', 'ASC')
            ->addOrderBy('n.repaymentDueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifier si une notification existe déjà pour un mandat et une date donnée
     *
     * @param int $mandateId
     * @param \DateTimeInterface $dueDate
     * @param string $type
     * @return bool
     */
    public function notificationExists(int $mandateId, \DateTimeInterface $dueDate, string $type): bool
    {
        $count = (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('n.mandate = :mandateId')
            ->andWhere('n.repaymentDueDate = :dueDate')
            ->andWhere('n.type = :type')
            ->setParameter('mandateId', $mandateId)
            ->setParameter('dueDate', $dueDate)
            ->setParameter('type', $type)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Supprimer les anciennes notifications lues (plus de 30 jours)
     *
     * @return int Nombre de notifications supprimées
     */
    public function deleteOldReadNotifications(): int
    {
        $date = new \DateTime('-30 days');
        
        return $this->createQueryBuilder('n')
            ->delete()
            ->where('n.status = :status')
            ->andWhere('n.readAt < :date')
            ->setParameter('status', RepaymentNotification::STATUS['READ'])
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }

    /**
     * Marquer toutes les notifications d'une agence comme lues
     *
     * @param Agency $agency
     * @return int Nombre de notifications mises à jour
     */
    public function markAllAsReadForAgency(Agency $agency): int
    {
        return $this->createQueryBuilder('n')
            ->update()
            ->set('n.status', ':status')
            ->set('n.readAt', ':readAt')
            ->where('n.agency = :agency')
            ->andWhere('n.status = :pending')
            ->setParameter('status', RepaymentNotification::STATUS['READ'])
            ->setParameter('readAt', new \DateTime())
            ->setParameter('agency', $agency)
            ->setParameter('pending', RepaymentNotification::STATUS['PENDING'])
            ->getQuery()
            ->execute();
    }
}
