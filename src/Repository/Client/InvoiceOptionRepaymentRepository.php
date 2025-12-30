<?php

namespace App\Repository\Client;

use App\Entity\Client\InvoiceOptionRepayment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method InvoiceOptionRepayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoiceOptionRepayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoiceOptionRepayment[]    findAll()
 * @method InvoiceOptionRepayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoiceOptionRepaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InvoiceOptionRepayment::class);
    }

    // /**
    //  * @return InvoiceOptionRepayment[] Returns an array of InvoiceOptionRepayment objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('i.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?InvoiceOptionRepayment
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
