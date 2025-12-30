<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionRepayment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionRepayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionRepayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionRepayment[]    findAll()
 * @method OptionRepayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionRepaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionRepayment::class);
    }

    // /**
    //  * @return OptionRepayment[] Returns an array of OptionRepayment objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('o.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?OptionRepayment
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
