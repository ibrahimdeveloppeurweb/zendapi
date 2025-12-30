<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\ImpotFoncier;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<ImpotFoncier>
 *
 * @method ImpotFoncier|null find($id, $lockMode = null, $lockVersion = null)
 * @method ImpotFoncier|null findOneBy(array $criteria, array $orderBy = null)
 * @method ImpotFoncier[]    findAll()
 * @method ImpotFoncier[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ImpotFoncierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImpotFoncier::class);
    }

    public function findCheckExist($agency, $mandate, $debut, $fin): ?ImpotFoncier
    {
        $query = $this->agency($agency);
        if(isset($mandate) && TypeVariable::is_not_null($mandate) && $mandate){
            $query = $query
                ->join('i.year', 'y')
                ->join('y.mandat', 'm')
                ->andWhere('m.id = :uuid')
                ->setParameter('uuid', $mandate->getId())
            ;
        }
        if(isset($debut) && TypeVariable::is_not_null($debut) && $debut){
            $query = $query
                ->andWhere('i.dateD = :dateD')
                ->setParameter('dateD', $debut)
            ;
        }
        if(isset($fin) && TypeVariable::is_not_null($fin) && $fin){
            $query = $query
                ->andWhere('i.dateF = :dateF')
                ->setParameter('dateF', $fin)
            ;
        }
        return $query->getQuery()->getOneOrNullResult();
    }
    
    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('i')
                ->andWhere('i.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('i');
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(ImpotFoncier $entity, bool $flush = true): void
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
    public function remove(ImpotFoncier $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return ImpotFoncier[] Returns an array of ImpotFoncier objects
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

    
}
