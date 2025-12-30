<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Tenant;
use App\Entity\Client\Penality;
use App\Entity\Client\Contract;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Penality|null find($id, $lockMode = null, $lockVersion = null)
 * @method Penality|null findOneBy(array $criteria, array $orderBy = null)
 * @method Penality[]    findAll()
 * @method Penality[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PenalityRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Penality::class);
    }

    /**
     * @param Agency $agency
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Contract|null $contract
     * @return Penality[]
     */
    public function findByAttribution(?User $user = null, $data, ?Agency $agency, ?Tenant $tenant=null, ?Contract $contract=null)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->join('p.rent', 'r')
                ->join('r.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :tenant')
                ->setParameter('tenant', $tenant->getId())
            ;
        }
        if(isset($contract) && TypeVariable::is_not_null($contract) && $contract){
            $query = $query
                ->join('p.rent', 're')
                ->join('re.contract', 'ce')
                ->andWhere('ce.id = :contract')
                ->setParameter('contract', $contract->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('p.rent', 'R')
                ->join('R.contract', 'C')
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
        $query = $query->orderBy('p.createdAt', 'DESC') ;


        return $query->getQuery()->getResult();
    }


    /**
    * @return Penality[] Returns an array of Tenant objects
    */
    /**
     * Undocumented function
     *
     * @param Tenant $tenant
     * @param Agency $agency
     * @param User|null $user
     * @return Penality[]
     */
    public function findByTenant(Tenant $tenant, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('p.rent', 'r')
            ->join('r.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('p.rent', 'R')
                ->join('R.contract', 'C')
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
     * Liste des penalites en fonction d'un contrat
     * @param Contract $contract
     * @param Agency $agency
     * @param User|null $user
     * @return Penality[]
     */
    public function findByContract(Contract $contract, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('p.rent', 'r')
            ->join('r.contract', 'c')
            ->andWhere('c.id = :uuid')
            ->setParameter('uuid', $contract->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('p.rent', 'R')
                ->join('R.contract', 'C')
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
     * Filtre des penalites
     * @param object $data
     * @param ?Tenant|null $tenant
     * @param User|null $user
     * @param Agency $agency
     * @return Penality[]
     */
    public function findFilter(object $data, ?Tenant $tenant, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('p.rent', 'r')
            ->join('r.contract', 'c')
            ->andWhere('c.etat <> :etatC')
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;

        if(isset($tenant) && $tenant){
            $query = $query
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('p.rent', 'R')
                ->join('R.contract', 'C')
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
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->join('c.rental', 'rtl')
                ->join('rtl.house', 'hos')
                ->join('hos.owner', 'ow')
                ->andWhere('ow.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('HOU.id = :uuidH')
                ->setParameter('uuidH', $data->bien);
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.mois >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('p.mois <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("p.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->join('p.invoice', 'ic')
                ->andWhere('LOWER(ic.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->join('p.invoice', 'ie')
                ->andWhere('ie.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->join('p.invoice', 'imin')
                ->andWhere('imin.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->join('p.invoice', 'ima')
                ->andWhere("ima.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.mois', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->join('p.invoice', 'io')
                ->orderBy('io.libelle', $this->type->trim($data->ordre))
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
            return $this->createQueryBuilder('p')
                ->andWhere('p.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('p');
    }

    // /**
    //  * @return Penality[] Returns an array of Penality objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('p.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Penality
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}