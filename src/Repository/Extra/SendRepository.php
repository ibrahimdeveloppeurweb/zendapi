<?php

namespace App\Repository\Extra;

use App\Entity\Extra\Send;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Send|null find($id, $lockMode = null, $lockVersion = null)
 * @method Send|null findOneBy(array $criteria, array $orderBy = null)
 * @method Send[]    findAll()
 * @method Send[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SendRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Send::class);
    }

    public function findAttenteSms()
    {
        return $this->createQueryBuilder('s')
            ->Where('s.type = :type')
            ->setParameter('type', 'SMS')
            ->andWhere('s.etat = :etat')
            ->setParameter('etat', 'ATTENTE')
            ->getQuery()
            ->getResult();
    }

    public function findAttenteMail()
    {        
        return $this->createQueryBuilder('s')
            ->Where('s.type = :type')
            ->setParameter('type', 'MAIL')
            ->andWhere('s.etat = :etat')
            ->setParameter('etat', 'ATTENTE')
            ->getQuery()
            ->getResult();
    }

    
    // /**
    //  * @return Send[] Returns an array of Send objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Send
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
