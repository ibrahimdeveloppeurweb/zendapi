<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionReturn;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionReturn|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionReturn|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionReturn[]    findAll()
 * @method OptionReturn[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionReturnRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionReturn::class);
    }

    // /**
    //  * @return OptionReturn[] Returns an array of OptionReturn objects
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
    public function findOneBySomeField($value): ?OptionReturn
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
