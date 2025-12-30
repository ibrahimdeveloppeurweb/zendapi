<?php

namespace App\Repository\Extra;

use App\Entity\Extra\Neighborhood;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Neighborhood>
 *
 * @method Neighborhood|null find($id, $lockMode = null, $lockVersion = null)
 * @method Neighborhood|null findOneBy(array $criteria, array $orderBy = null)
 * @method Neighborhood[]    findAll()
 * @method Neighborhood[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NeighborhoodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Neighborhood::class);
    }

    /**
      * @return Neighborhood[] Returns an array of Neighborhood objects
      */
    public function findByParent($country=null, $city=null, $common=null)
    {
        $query= $this->createQueryBuilder('n');
        $query
            ->leftJoin('n.common', 'c')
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
                ->andWhere('ci.id = :city')
                ->setParameter('city', $city->getId())
            ;
        }
        if($common){
            $query
                ->andWhere('c.id = :city')
                ->setParameter('city', $city->getId())
            ;
        }
        $query->orderBy('n.libelle', 'ASC');
        return $query->getQuery()->getResult();
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Neighborhood $entity, bool $flush = true): void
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
    public function remove(Neighborhood $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Neighborhood[] Returns an array of Neighborhood objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('n.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Neighborhood
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
