<?php

namespace App\Repository\Client;

use App\Entity\Client\InvoiceRepayment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method InvoiceRepayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoiceRepayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoiceRepayment[]    findAll()
 * @method InvoiceRepayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoiceRepaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InvoiceRepayment::class);
    }

    /**
    * @return InvoiceRepayment[] Returns an array of InvoiceRepayment objects
    */
    public function findByRepayment($repayment, $etat, $agency){
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('i.etat <>:etat')
            ->setParameter('etat', InvoiceRepayment::ETAT[$etat])
        ;

        if($repayment){
            $query = $query
                ->leftJoin('i.repayment', 'r')
                ->andWhere('r.id = :uuid')
                ->setParameter('uuid', $repayment->getId())
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    public function agency($agency)
    {
        return $query = $this->createQueryBuilder('i')
            ->andWhere('i.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return InvoiceRepayment[] Returns an array of InvoiceRepayment objects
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
    public function findOneBySomeField($value): ?InvoiceRepayment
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
