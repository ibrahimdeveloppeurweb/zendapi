<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Tenant;
use App\Entity\Client\Terminate;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Terminate|null find($id, $lockMode = null, $lockVersion = null)
 * @method Terminate|null findOneBy(array $criteria, array $orderBy = null)
 * @method Terminate[]    findAll()
 * @method Terminate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TerminateRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Terminate::class);
    }

    /**
     * @return Terminate[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->join('t.contract', 'c')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.validateurs', 'v')
            ->andWhere('t.etat = :etat')
            ->setParameter('etat', Terminate::ETAT['INVALIDE'])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('v.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency $agency
     * @param User|null $user
     * @param Tenant|null $tenant
     * @return Terminate[]
     */
    public function findByAttribution(?User $user = null, $data, ?Agency $agency, ?Tenant $tenant=null)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->join('t.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :tenant')
                ->setParameter('tenant', $tenant->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('t.contract', 'C')
                ->join('C.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('t.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * @param User|null $user
     * @param Tenant|null $tenant
     * @return Terminate[] Returns an array of Terminate objects
     */
    public function findByTenant($agency, $tenant, ?User $user = null)
    {
        $query = $this->agency($agency);

        if(isset($tenant) && $tenant){
            $query = $query
                ->join('t.contract', 'c')
                ->join('c.tenant', 'te')
                ->andWhere('te.id = :uuid')
                ->setParameter('uuid', $tenant)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('t.contract', 'C')
                ->join('C.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        
        return $query->getQuery()->getResult();
    }

    /**
     * @param User|null $user
     * @param Tenant|null $tenant
     * @return Terminate[] Returns an array of Terminate objects
     */
    public function findFilter($data, $tenant, $agency, ?User $user = null)
    {
        $query = $this->agency($agency);

        if(isset($tenant) && $tenant){
            $query = $query
                ->join('t.contract', 'c')
                ->join('c.tenant', 'te')
                ->andWhere('te.id = :uuid')
                ->setParameter('uuid', $tenant)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('t.contract', 'C')
                ->join('C.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                // ->join('t.contract', 'c')
                // ->join('c.tenant', 'te')
                ->andWhere('te.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('t.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->join('t.contract', 'cr')
                ->join('cr.rental', 'rtl')
                ->join('rtl.house', 'hos')
                ->join('hos.owner', 'ow')
                ->andWhere('ow.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('t.contract', 'c')
                ->andWhere('HOU.id = :uuidH')
                ->setParameter('uuidH', $data->bien);
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('t.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('t.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("t.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(t.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('t.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('t.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("t.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('t.date', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        
        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Terminate[] Returns an array of Terminate objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('t.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Terminate
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}