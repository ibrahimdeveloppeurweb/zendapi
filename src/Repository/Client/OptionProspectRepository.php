<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\OptionProspect;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<OptionProspect>
 *
 * @method OptionProspect|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionProspect|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionProspect[]    findAll()
 * @method OptionProspect[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionProspectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionProspect::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(OptionProspect $entity, bool $flush = true): void
    {
        $this->_em->persist($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findEtapeProspect($agency, $prospect, $etape): ?OptionProspect
    {
        $query = $this->agency($agency);
        $query 
            ->join('o.prospect', 'p')
            ->join('o.etape', 'e')
            ->andWhere('p.id = :uuid')
            ->andWhere('e.libelle = :libelle')
            ->setParameter('libelle', $etape)
            ->setParameter('uuid', $prospect->getId())
        ;
        return $query->getQuery()->getOneOrNullResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('o')
                ->andWhere('o.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('n');
    }

    /**
    * @return OptionProspect[] Returns an array of OptionProspect objects
    */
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
¥
    // /**
    //  * @return OptionProspect[] Returns an array of OptionProspect objects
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
    public function findOneBySomeField($value): ?OptionProspect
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
