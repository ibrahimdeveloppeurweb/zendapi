<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionQuote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionQuote|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionQuote|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionQuote[]    findAll()
 * @method OptionQuote[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionQuoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionQuote::class);
    }

    // /**
    //  * @return OptionQuote[] Returns an array of OptionQuote objects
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
    public function findOneBySomeField($value): ?OptionQuote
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
