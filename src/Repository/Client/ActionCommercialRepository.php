<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\ActionCommercial;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<ActionCommercial>
 *
 * @method ActionCommercial|null find($id, $lockMode = null, $lockVersion = null)
 * @method ActionCommercial|null findOneBy(array $criteria, array $orderBy = null)
 * @method ActionCommercial[]    findAll()
 * @method ActionCommercial[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ActionCommercialRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */    
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, ActionCommercial::class);
    }

    /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return float
     */
    public function findCountBord($agency, $data, $type=null, $user=null, $subdivision=null, $promotion=null, $debut=null, $fin=null)
    {   
        $Deb = $debut ?? $data->dateD;
        $Fin = $fin ?? $data->dateF;
        $query = $this->agency($agency)->select('COUNT(a.uuid)');
        $query = $query
            ->leftJoin('a.prospect','p')
            ->leftJoin('p.attribuates','at')
            ->leftJoin('at.user','u')
            ->leftJoin('p.reservations','re')
            ->leftJoin('re.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','i')
            ->leftJoin('i.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('a.type = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($promotion) && TypeVariable::is_not_null($promotion) && $promotion){
            $query = $query
                ->andWhere('pro.id = :proId')
                ->setParameter('proId', $promotion->getId())
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('pro.id = :proUuid')
                ->setParameter('proUuid', $data->autre)
            ;
        }
        if(isset($subdivision) && TypeVariable::is_not_null($subdivision) && $subdivision){
            $query = $query
                ->andWhere('sub.id = :subId')
                ->setParameter('subId', $subdivision->getId())
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('sub.id = :subUuid')
                ->setParameter('subUuid', $data->bien)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('u.id = :userUuid')
                ->setParameter('userUuid', $user->getId())
            ;
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $data->libelle)
            ;
        }
        if(isset($Deb) && TypeVariable::is_not_null($Deb) && $Deb){
            $query = $query
                ->andWhere('a.createdAt >= :dateD')
                ->setParameter('dateD', $Deb)
            ;
        }
        if(isset($Fin) && TypeVariable::is_not_null($Fin) && $Fin){
            $query = $query
                ->andWhere('a.createdAt <= :dateF')
                ->setParameter('dateF', $Fin)
            ;
        }

        return (int)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('a')
                ->andWhere('a.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('r');
    }
    

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(ActionCommercial $entity, bool $flush = true): void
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
    public function remove(ActionCommercial $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return ActionCommercial[] Returns an array of ActionCommercial objects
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
    public function findOneBySomeField($value): ?ActionCommercial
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
