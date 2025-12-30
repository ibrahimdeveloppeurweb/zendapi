<?php

namespace App\Repository\Client;

use App\Entity\Client\YearImpotFoncier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<YearImpotFoncier>
 *
 * @method YearImpotFoncier|null find($id, $lockMode = null, $lockVersion = null)
 * @method YearImpotFoncier|null findOneBy(array $criteria, array $orderBy = null)
 * @method YearImpotFoncier[]    findAll()
 * @method YearImpotFoncier[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class YearImpotFoncierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, YearImpotFoncier::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(YearImpotFoncier $entity, bool $flush = true): void
    {
        $this->_em->persist($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function remove(YearImpotFoncier $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return YearImpotFoncier[] Returns an array of YearImpotFoncier objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('y')
            ->andWhere('y.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('y.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?YearImpotFoncier
    {
        return $this->createQueryBuilder('y')
            ->andWhere('y.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
