<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Prospect;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Client\InvoicePreservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<InvoicePreservation>
 *
 * @method InvoicePreservation|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoicePreservation|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoicePreservation[]    findAll()
 * @method InvoicePreservation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoicePreservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InvoicePreservation::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(InvoicePreservation $entity, bool $flush = true): void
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
    public function remove(InvoicePreservation $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    
     /**
     * @param Tenant $tenant
     * @param string|null $type
     * @param Agency|null $agency
     * @param User|null $user
     * @return Invoice[]
     */
    public function findByProspect(Prospect $prospect, ?string $type, ?Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.reservation', 'r')
            ->join('r.prospect', 'p')
            ->andWhere('p.id = :uuid')
            ->setParameter('uuid', $prospect->getId())
        ;
        // if(isset($user) && $user && $user->getIsRoot() == false){
        //     $query = $query
        //         ->join('i.contract', 'CON')
        //         ->join('CON.rental', 'REN')
        //         ->join('REN.house', 'HOU')
        //         ->leftJoin('HOU.attribuates', 'at')
        //         ->leftJoin('at.user', 'U')
        //         ->andWhere('U.id = :user')
        //         ->setParameter('user', $user->getId())
        //     ;
        // }
       
        return $query->getQuery()->getResult();
    }

        /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return InvoicePreservation[]
     */
    public function findRowBord($agency, $data, $type, $operation)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('i.reservation','r')
            ->leftJoin('r.prospect','p')
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u')
            ->leftJoin('r.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','is')
            ->leftJoin('is.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', $type)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('pro.id = :proUuid')
                ->setParameter('proUuid', $data->autre)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('sub.id = :subUuid')
                ->setParameter('subUuid', $data->bien)
            ;
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $data->libelle)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return float
     */
    public function findCountBord($agency, $data, $type, $operation)
    {
        if($operation === "COUNT"){
            $query = $this->agency($agency)->select('COUNT(i.uuid)');
        }else{
            $query = $this->agency($agency)->select('COUNT(i.montant) as montant');
        }
        $query = $query
            ->leftJoin('i.reservation','r')
            ->leftJoin('r.prospect','p')
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u')
            ->leftJoin('r.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','is')
            ->leftJoin('is.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', $type)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('pro.id = :proUuid')
                ->setParameter('proUuid', $data->autre)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('sub.id = :subUuid')
                ->setParameter('subUuid', $data->bien)
            ;
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $data->libelle)
            ;
        }

        return (int)$query->getQuery()->getSingleScalarResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }


    // /**
    //  * @return InvoicePreservation[] Returns an array of InvoicePreservation objects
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

    /*
    public function findOneBySomeField($value): ?InvoicePreservation
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
