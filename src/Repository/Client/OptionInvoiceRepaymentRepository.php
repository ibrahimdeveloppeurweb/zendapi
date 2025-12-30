<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionInvoiceRepayment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionInvoiceRepayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionInvoiceRepayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionInvoiceRepayment[]    findAll()
 * @method OptionInvoiceRepayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionInvoiceRepaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionInvoiceRepayment::class);
    }

    // /**
    //  * @return OptionInvoiceRepayment[] Returns an array of OptionInvoiceRepayment objects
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
    public function findOneBySomeField($value): ?OptionInvoiceRepayment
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
