<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionInvoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionInvoice|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionInvoice|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionInvoice[]    findAll()
 * @method OptionInvoice[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionInvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionInvoice::class);
    }

    // /**
    //  * @return OptionInvoice[] Returns an array of OptionInvoice objects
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
    public function findOneBySomeField($value): ?OptionInvoice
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
