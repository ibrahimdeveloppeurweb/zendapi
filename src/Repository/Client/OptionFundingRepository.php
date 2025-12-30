<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionFunding;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionFunding|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionFunding|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionFunding[]    findAll()
 * @method OptionFunding[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionFundingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionFunding::class);
    }

    /**
    * @return float Returns an number of OptionFunding objects
    */
    public function findByMensualite($funding)
    {
        $query = $this->agency($funding->getAgency())->select('SUM(o.mensualite) as mensualite');
        $query = $query
            ->join('o.funding', 'f')
            ->andWhere('f.id = :uuid')
            ->setParameter('uuid', $funding->getId())
        ;

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return OptionFunding[] Returns an array of OptionFunding objects 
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
    public function findOneBySomeField($value): ?OptionFunding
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
