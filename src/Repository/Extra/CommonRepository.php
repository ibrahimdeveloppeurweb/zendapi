<?php

namespace App\Repository\Extra;

use App\Entity\Extra\Common;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Common>
 *
 * @method Common|null find($id, $lockMode = null, $lockVersion = null)
 * @method Common|null findOneBy(array $criteria, array $orderBy = null)
 * @method Common[]    findAll()
 * @method Common[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CommonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Common::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Common $entity, bool $flush = true): void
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
    public function remove(Common $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
      * @return Common[] Returns an array of Common objects
      */
    public function findByParent($country=null, $city=null)
    {
        $query= $this->createQueryBuilder('c');
        $query
            ->leftJoin('c.city', 'ci')
            ->leftJoin('ci.country', 'co')
        ;
        if($country){
            $query
                ->andWhere('co.id = :country')
                ->setParameter('country', $country->getId())
            ;
        }
        if($city){
            $query
                ->andWhere('c.id = :city')
                ->setParameter('city', $city->getId())
            ;
        }
        $query
            ->orderBy('c.libelle', 'ASC')
        ;
        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return Common[] Returns an array of Common objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('c.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Common
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
