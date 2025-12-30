<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionMutate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionMutate|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionMutate|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionMutate[]    findAll()
 * @method OptionMutate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionMutateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionMutate::class);
    }

    // /**
    //  * @return OptionMutate[] Returns an array of OptionMutate objects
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
    public function findOneBySomeField($value): ?OptionMutate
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
