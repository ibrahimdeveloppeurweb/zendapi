<?php

namespace App\Repository\Client;

use App\Entity\Client\SousAvis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method SousAvis|null find($id, $lockMode = null, $lockVersion = null)
 * @method SousAvis|null findOneBy(array $criteria, array $orderBy = null)
 * @method SousAvis[]    findAll()
 * @method SousAvis[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SousAvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SousAvis::class);
    }

    // /**
    //  * @return SousAvis[] Returns an array of SousAvis objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?SousAvis
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
