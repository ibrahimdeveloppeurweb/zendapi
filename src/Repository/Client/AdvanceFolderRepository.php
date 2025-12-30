<?php

namespace App\Repository\Client;

use App\Entity\Client\AdvanceFolder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AdvanceFolder|null find($id, $lockMode = null, $lockVersion = null)
 * @method AdvanceFolder|null findOneBy(array $criteria, array $orderBy = null)
 * @method AdvanceFolder[]    findAll()
 * @method AdvanceFolder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AdvanceFolderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AdvanceFolder::class);
    }

    // /**
    //  * @return AdvanceFolder[] Returns an array of AdvanceFolder objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('a.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?AdvanceFolder
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
