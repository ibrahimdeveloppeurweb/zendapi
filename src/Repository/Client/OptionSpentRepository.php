<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionSpent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionSpent|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionSpent|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionSpent[]    findAll()
 * @method OptionSpent[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionSpentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionSpent::class);
    }

    // /**
    //  * @return OptionSpent[] Returns an array of OptionSpent objects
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
    public function findOneBySomeField($value): ?OptionSpent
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
