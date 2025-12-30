<?php

namespace App\Repository\Client;

use App\Entity\Client\ImpotFoncierRepayment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ImpotFoncierRepaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImpotFoncierRepayment::class);
    }

    /**
     * Récupérer les impôts non payés pour un immeuble
     */
    public function findUnpaidByHouse($houseId)
    {
        return $this->createQueryBuilder('i')
            ->where('i.house = :house')
            ->andWhere('i.etat = :etat')
            ->setParameter('house', $houseId)
            ->setParameter('etat', ImpotFoncierRepayment::ETAT['ATTENTE'])
            ->orderBy('i.periode', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupérer les impôts pour une période donnée
     */
    public function findByPeriod($houseId, \DateTime $startDate, \DateTime $endDate)
    {
        return $this->createQueryBuilder('i')
            ->where('i.house = :house')
            ->andWhere('i.periode >= :start')
            ->andWhere('i.periode <= :end')
            ->setParameter('house', $houseId)
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->orderBy('i.periode', 'ASC')
            ->getQuery()
            ->getResult();
    }
}