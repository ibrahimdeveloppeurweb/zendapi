<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionFolder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OptionFolder|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionFolder|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionFolder[]    findAll()
 * @method OptionFolder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionFolderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionFolder::class);
    }

    // /**
    //  * @return OptionFolder[] Returns an array of OptionFolder objects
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
    public function findOneBySomeField($value): ?OptionFolder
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
