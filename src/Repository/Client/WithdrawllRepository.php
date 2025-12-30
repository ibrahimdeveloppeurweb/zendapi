<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Treasury;
use App\Entity\Client\Withdrawll;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Withdrawll>
 *
 * @method Withdrawll|null find($id, $lockMode = null, $lockVersion = null)
 * @method Withdrawll|null findOneBy(array $criteria, array $orderBy = null)
 * @method Withdrawll[]    findAll()
 * @method Withdrawll[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WithdrawllRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Withdrawll::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Withdrawll $entity, bool $flush = true): void
    {
        $this->_em->persist($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
    * @return float Returns an number of Spent objects
    */
    public function findBySum(Treasury $treasury, Agency $agency)
    {
        $query = $this->agency($agency)->select('SUM(w.montant) as montant');
        $query = $query
            ->join('w.treasury', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $treasury->getId())
        ;

        $query = $query->andWhere('w.skipped = :skipped')
            ->setParameter('skipped', false);
        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * @param object $data
     * @param Agency $agency
     * @param User|null $user
     * @return Owner[]
     */
    public function findFilter(object $data, $owner, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('w.owner', 'o')
        ;
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
            ->andWhere('o.id = :uuid')
            ->setParameter('uuid', $owner->getId())
            ;
        }
        
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('w.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('w.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("w.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('w.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("w.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('w.date', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('w')
                ->andWhere('w.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('w');
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function remove(Withdrawll $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Withdrawll[] Returns an array of Withdrawll objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('r.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Withdrawll
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
