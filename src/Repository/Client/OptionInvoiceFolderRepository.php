<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionInvoiceFolder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionInvoiceFolder|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionInvoiceFolder|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionInvoiceFolder[]    findAll()
 * @method OptionInvoiceFolder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionInvoiceFolderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionInvoiceFolder::class);
    }

    // /**
    //  * @return OptionInvoiceFolder[] Returns an array of OptionInvoiceFolder objects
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
    public function findOneBySomeField($value): ?OptionInvoiceFolder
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
