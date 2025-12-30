<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionDeduct;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionDeduct|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionDeduct|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionDeduct[]    findAll()
 * @method OptionDeduct[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionDeductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionDeduct::class);
    }

    // /**
    //  * @return OptionDeduct[] Returns an array of OptionDeduct objects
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
    public function findOneBySomeField($value): ?OptionDeduct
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
