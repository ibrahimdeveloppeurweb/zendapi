<?php

namespace App\Repository\Admin;

use App\Entity\Admin\OptionPackage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionPackage|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionPackage|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionPackage[]    findAll()
 * @method OptionPackage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionPackageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionPackage::class);
    }

    // /**
    //  * @return OptionPackage[] Returns an array of OptionPackage objects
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
    public function findOneBySomeField($value): ?OptionPackage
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
