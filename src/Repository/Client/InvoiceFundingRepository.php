<?php

namespace App\Repository\Client;

use App\Entity\Client\InvoiceFunding;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method InvoiceFunding|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoiceFunding|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoiceFunding[]    findAll()
 * @method InvoiceFunding[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoiceFundingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InvoiceFunding::class);
    }
    
    /**
    * @return InvoiceFunding[] Returns an array of InvoiceFunding objects
    */
    public function findByConstruction($construction, $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.funding', 'f')
            ->join('f.construction', 'c')
            ->andWhere('c.id = :uuid')
            ->setParameter('uuid', $construction->getId())
        ;

        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return InvoiceFundingRepository[] Returns an array of InvoiceFundingRepository objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('f.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?InvoiceFundingRepository
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
