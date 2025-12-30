<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\RenewPayment;
use App\Entity\Client\Tenant;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RenewPayment>
 *
 * @method RenewPayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method RenewPayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method RenewPayment[]    findAll()
 * @method RenewPayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RenewPaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RenewPayment::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(RenewPayment $entity, bool $flush = true): void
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
    public function remove(RenewPayment $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

     /**
     * Liste des paiements sur une periode en fonction de l'etat, statut et l'utilisateur (User create)
     * @param Agency $agency
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $etat
     * @param string|null $status
     * @param string|null $user
     * @param User|null $userE
     * @return RenewPayment[]
     */
    public function findByDate(Agency $agency, ?\DateTime $dateD, ?\DateTime $dateF, ?string $etat, ?string $status, ?string $user, ?User $userE)
    {
        $query = $this->agency($agency);
        $query 
            ->andWhere('re.annuler = :annuler')
            ->setParameter('annuler', RenewPayment::ANNULER['NON']);
        if(isset($userE) && TypeVariable::is_not_null($userE) && $userE && $userE->getIsRoot() == false){
            $query = $query
                ->leftJoin('re.invoice', 'in')
                ->leftJoin('in.contract', 'co')
                ->leftJoin('co.rental', 'r')
                ->leftJoin('r.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $userE->getId())
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('re.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if(isset($status) && TypeVariable::is_not_null($status) && $status){
            $query = $query
                ->andWhere('re.status <> :status')
                ->setParameter('status', $status)
            ;
        }
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('re.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('re.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->join('re.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username')
                ->setParameter('username', '%'.$user.'%')
            ;
        }
        return $query->orderBy('re.id', 'DESC')->getQuery()->getResult();
    }


        /**
     * Liste des paiements en fonction d'un locataire
     * @param User|null $user
     * @param Tenant $tenant
     * @param Agency $agency
     * @return RenewPayment[]
     */
    public function findByTenant(Tenant $tenant, Agency $agency, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query
            ->join('re.invoice', 'i')
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', RenewPayment::ANNULER['NON'])
        ;

        $query = $query->orderBy('re.createdAt', 'DESC') ;
        return $query->getQuery()->getResult();
    }

      /**
     * Recuperer un paiement si il vous est attribuer
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Agency|null $agency
     * @return RenewPayment[]
     */
    public function findByAttribution(?User $user, $data, $agency, ?Tenant $tenant = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('re.annuler = :annuler')
            ->setParameter('annuler', RenewPayment::ANNULER['NON'])
        ;

        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->leftJoin('re.invoice', 'i')
                ->leftJoin('i.contract', 'c')
                ->leftJoin('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('re.invoice', 'in')
                ->leftJoin('in.contract', 'co')
                ->leftJoin('co.rental', 'r')
                ->leftJoin('r.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
            $query = $query->setMaxResults(30)  ;
        }

        $query = $query->orderBy('re.id', 'DESC') ;
        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('re')
                ->andWhere('re.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('re');
    }

    // /**
    //  * @return RenewPayment[] Returns an array of RenewPayment objects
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
    public function findOneBySomeField($value): ?RenewPayment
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
