<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Renew;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Renew|null find($id, $lockMode = null, $lockVersion = null)
 * @method Renew|null findOneBy(array $criteria, array $orderBy = null)
 * @method Renew[]    findAll()
 * @method Renew[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RenewRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Renew::class);
    }

    /**
     * @return Renew[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.contract', 'c')
            ->leftJoin('c.rental', 're')
            ->leftJoin('re.house', 'h')
            ->leftJoin('h.validateurs', 'v')
            ->andWhere('r.etat = :etat')
            ->setParameter('etat', Renew::ETAT['INACTIF'])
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
     * @return Renew[]
     */
    public function findByAttribution(?User $user = null, $data, ?Agency $agency)
    {
        $query = $this->agency($agency);
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.contract', 'C')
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
        $query = $query->orderBy('r.createdAt', 'DESC') ;


        return $query->getQuery()->getResult();
    }

    /**
     * @param User|null $user
     * @return Renew[] Returns an array of Tenant objects
     */
    public function findFilter($data, $tenant, $agency, ?User $user = null)
    {
        $query = $this->agency($agency);

        if(isset($tenant) && $tenant){
            $query = $query
                ->join('r.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.contract', 'C')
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
                ->join('r.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('r.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('r.contract', 'cr')
                ->join('cr.rental', 'rtl')
                ->join('rtl.house', 'hos')
                ->join('hos.owner', 'ow')
                ->andWhere('LOWER(ow.nom) LIKE :nomP')
                ->setParameter('nomP', '%'.$this->type->trim($data->autre).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('r.contract', 'cr')
                ->andWhere('LOWER(cr.code) LIKE :Ccode')
                ->setParameter('Ccode', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('r.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('r.dateFin <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("r.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(r.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('r.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("r.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('r.date', $this->type->trim($data->ordre))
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
        return $this->createQueryBuilder('r')
            ->andWhere('r.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Renew[] Returns an array of Renew objects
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
    public function findOneBySomeField($value): ?Renew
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