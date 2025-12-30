<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionHouse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionHouse|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionHouse|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionHouse[]    findAll()
 * @method OptionHouse[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionHouseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionHouse::class);
    }

    // /**
    //  * @return OptionHouse[] Returns an array of OptionHouse objects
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
    public function findOneBySomeField($value): ?OptionHouse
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
