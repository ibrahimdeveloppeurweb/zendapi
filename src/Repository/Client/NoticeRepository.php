<?php

namespace App\Repository\Client;

use App\Entity\Client\GroupedContract;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Notice;
use App\Entity\Client\Tenant;
use App\Entity\Client\Contract;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Avis|null find($id, $lockMode = null, $lockVersion = null)
 * @method Avis|null findOneBy(array $criteria, array $orderBy = null)
 * @method Avis[]    findAll()
 * @method Avis[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NoticeRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Notice::class);
    }

    /**
     * Liste des avis d'echeance en fonction d'un locataire
     * @param Agency $agency
     * @param User|null $user
     * @param Tenant|null $tenant
     * @return Notice[]
     */
    public function findByAttribution(?User $user = null, $data, ?Agency $agency, ?Tenant $tenant=null)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->join('n.rent', 're')
                ->join('re.contract', 'co')
                ->join('co.tenant', 'te')
                ->andWhere('te.id = :tenant')
                ->setParameter('tenant', $tenant->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('n.rent', 'R')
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
        $query = $query->orderBy('n.id', 'DESC') ;


        return $query->getQuery()->getResult();
    }

    /**
     * Recupere la date du dernier avis d'echance genere pour un contrat
     * @param Contract $contract
     * @param Agency|null $agency
     * @return \DateTime|null
     */
    public function findLastNoticeDate(Contract $contract, ?Agency $agency): ?\DateTime
    {
        $query = $this->agency($agency);
        $query->select('r.date')
            ->leftJoin('n.rent', 'r')
            ->andWhere('n.contract = :contract')
            ->setParameter('contract', $contract)
            ->orderBy('r.date', 'DESC')
            ->setMaxResults(1)
        ;

        return $query->getQuery()->getOneOrNullResult() ? $query->getQuery()->getOneOrNullResult()['date'] : $query->getQuery()->getOneOrNullResult();
    }

    /**
     * Recupere la date du dernier avis d'echance genere pour un contrat
     * @param Contract $contract
     * @param Agency|null $agency
     * @return \DateTime|null
     */
    public function findLastNoticeDateForGroupedContract(GroupedContract $contract, ?Agency $agency): ?\DateTime
    {
        $query = $this->agency($agency);
        $query->select('r.date')
            ->leftJoin('n.rent', 'r')
            ->andWhere('n.groupedContract = :contract')
            ->setParameter('contract', $contract)
            ->orderBy('r.date', 'DESC')
            ->setMaxResults(1)
        ;

        return $query->getQuery()->getOneOrNullResult() ? $query->getQuery()->getOneOrNullResult()['date'] : $query->getQuery()->getOneOrNullResult();
    }

    /**
     * Recupere le dernier avis d'echance genere pour un contrat
     * @param Contract $contract
     * @param Agency|null $agency
     * @return Notice|null
     */
    public function findLastNotice(Contract $contract, ?Agency $agency): ?Notice
    {
        $query = $this->agency($agency);
        $query
            ->andWhere('n.contract = :contract')
            ->setParameter('contract', $contract)
            ->orderBy('n.id', 'DESC')
            ->setMaxResults(1)
        ;
        
        return $query->getQuery()->getOneOrNullResult();
    }

    /**
     * Recupere le dernier avis d'echance genere pour un contrat
     * @param Contract $contract
     * @param Agency|null $agency
     * @return Notice|null
     */
    public function findNoticeByLibelle(Contract $contract, ?Agency $agency): ?Notice
    {
        $query = $this->agency($agency);
        $query
            ->andWhere('n.contract = :contract')
            ->setParameter('contract', $contract)
            ->orderBy('n.id', 'DESC')
            ->setMaxResults(1)
        ;
        
        return $query->getQuery()->getOneOrNullResult();
    }

    /**
     * Verifier si un avis echeance existe
     * @param Contract $contract
     * @param Agency $agency
     * @param \DateTime $date
     * @return Notice
     */
    public function findByMonth(Contract $contract, Agency $agency, \DateTime $date)
    {
        $query = $this->agency($agency);
        $query
            ->join('n.rent', 'r')
            ->andWhere('n.contract = :contract')
            ->setParameter('contract', $contract)
            ->andWhere('r.date = :date')
            ->setParameter('date', $date)
        ;

        return $query->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    /**
     * Verifier si un avis echeance existe
     * @param Contract $contract
     * @param Agency $agency
     * @param \DateTime $date
     * @return Notice
     */
    public function findByMonthG(GroupedContract $contract, Agency $agency, \DateTime $date)
    {
        $query = $this->agency($agency);
        $query
            ->join('n.rent', 'r')
            ->andWhere('n.groupedContract = :contract')
            ->setParameter('contract', $contract)
            ->andWhere('r.date = :date')
            ->setParameter('date', $date)
        ;

        return $query->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    /**
     * Liste des avis d'echeance en fonction d'un locataire
     * @param Agency $agency
     * @param Tenant $tenant
     * @param User|null $user
     * @return Notice[]
     */
    public function findByTenant(Agency $agency, Tenant $tenant, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query
            ->join('n.rent', 'r')
            ->join('r.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('n.rent', 'R')
                ->join('R.contract', 'C')
                ->join('C.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        $query = $query->orderBy('n.id', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Liste des avis d'echeance en fonction d'un locataire
     * @param Agency $agency
     * @param Tenant $tenant
     * @param User|null $user
     * @return Notice[]
     */
    public function findByTenantC(Agency $agency, Tenant $tenant, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query
            ->join('n.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('n.rent', 'R')
                ->join('R.contract', 'C')
                ->join('C.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        $query = $query->orderBy('n.id', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Filtre des avis d'eheances
     * @param object $data
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Agency $agency
     * @return Notice[]
     */
    public function findFilter(object $data, ?Tenant $tenant, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('n.contract', 'c')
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
                ->join('n.rent', 'R')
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
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('tncreateBy', 'u')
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
                ->join('n.rent', 'r')
                ->andWhere('r.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->join('n.rent', 're')
                ->andWhere('re.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("n.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(n.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->join('n.rent', 're')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('n.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("n.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('n.id', $this->type->trim($data->ordre))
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
     * Listes de toutes les factures non soldé
     * @return Invoice[]
     */
    public function findInvoiceNotPaid()
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.etat <> :val')
            ->getQuery()
            ->getResult()
        ;
    }

    /** 
     * Listes de toutes les factures de type loyer et non soldé
     * @return Invoice[]
     */
    public function findInvoiceRentNotPaid()
    {
        return $this->createQueryBuilder('i')
            ->where('i.type = :type')
            ->andWhere('i.etat <> :val')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('n')
                ->andWhere('n.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('n');
    }

    // /**
    //  * @return Avis[] Returns an array of Avis objects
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
    public function findOneBySomeField($value): ?Avis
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