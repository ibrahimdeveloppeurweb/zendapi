<?php

namespace App\Repository\Admin;

use App\Entity\Admin\OptionBill;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method OptionBill|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionBill|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionBill[]    findAll()
 * @method OptionBill[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionBillRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionBill::class);
    }

    // /**
    //  * @return OptionBill[] Returns an array of OptionBill objects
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
    public function findOneBySomeField($value): ?OptionBill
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
