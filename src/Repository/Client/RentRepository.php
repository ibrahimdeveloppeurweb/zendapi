<?php

namespace App\Repository\Client;

use App\Entity\Client\GroupedContract;
use App\Utils\TypeVariable;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Tenant;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Entity\Client\Owner;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Rent|null find($id, $lockMode = null, $lockVersion = null)
 * @method Rent|null findOneBy(array $criteria, array $orderBy = null)
 * @method Rent[]    findAll()
 * @method Rent[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RentRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Rent::class);
    }

    /**
     * Recuperer un paiement si il vous est attribuer
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Contract|null $contrat
     * @param Agency|null $agency
     * @return Rent[]
     */
    public function findByAttribution(?User $user, $data, $agency, ?Tenant $tenant = null, ?Contract $contrat = null)
    {
        $query = $this->agency($agency);

        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant && isset($contrat) && TypeVariable::is_not_null($contrat) && $contrat){
            $query = $query
                ->join('r.contract', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $contrat->getId())
            ;
        }

        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant && !TypeVariable::is_not_null($contrat)){
            $query = $query
                ->join('r.contract', 'c')
                ->leftJoin('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.contract', 'C')
                ->leftJoin('C.rental', 'R')
                ->leftJoin('R.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat)){
            $query = $this->createQueryBuilder('r')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$data->etat])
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
     * Recuperer un paiement si il vous est attribuer
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param GroupedContract|null $contrat
     * @param Agency|null $agency
     * @return Rent[]
     */
    public function findByAttributionGrouped(?User $user, $data, $agency, ?Tenant $tenant = null, ?GroupedContract $contrat = null)
    {
        $query = $this->agency($agency);

        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant && isset($contrat) && TypeVariable::is_not_null($contrat) && $contrat){
            $query = $query
                ->join('r.groupedContract', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $contrat->getId())
            ;
        }

        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant && !TypeVariable::is_not_null($contrat)){
            $query = $query
                ->join('r.groupedContract', 'c')
                ->leftJoin('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.groupedContract', 'C')
                ->leftJoin('C.rentals', 'R')
                ->leftJoin('R.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat)){
            $query = $this->createQueryBuilder('r')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$data->etat])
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
     * Retourne tous les loyers crees a partir d'une date
     * @param \DateTime $date
     * @return Rent[]
     */
    public function findByBetwen(\DateTime $date)
    {
        // $query = $this->createQueryBuilder('r');
        
        // $query = $query
        //     ->andWhere('r.type = :type')
        //     ->setParameter('type', 'LOYER')
        // ;

        // $query = $query
        //     ->andWhere('r.createdAt >= :date')
        //     ->setParameter('date', $date);
        // ;

        // $query = $query
        //     ->andWhere('r.mois = :mois')
        //     ->setParameter('mois', 'Loyer de septembre 2023')
        // ;

        // $query = $query
        //     ->andWhere('r.createBy IS NULL')
        // ;

        $query = $this->createQueryBuilder('r');

        $query = $query
            ->join('r.invoice', 'i')
            ->where($query->expr()->eq('r.mois', ':mois'))
            ->andWhere($query->expr()->isNull('r.deletedAt'))
            ->andWhere($query->expr()->eq('r.type', ':rentType'))
            ->andWhere($query->expr()->lte('r.createdAt', ':endDate'))
            ->andWhere($query->expr()->gte('r.createdAt', ':startDate'))
            ->andWhere($query->expr()->eq('i.type', ':invoiceType'))
            ->andWhere($query->expr()->eq('i.generation', ':invoiceGeneration'))
            ->setParameter('mois', 'Loyer de novembre 2023')
            ->setParameter('rentType', 'LOYER')
            ->setParameter('endDate', '2023-10-05')
            ->setParameter('startDate', '2023-09-25')
            ->setParameter('invoiceType', 'LOYER')
            ->setParameter('invoiceGeneration', 'AUTO')
        ;

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param object $data
     * @param Agency $agency
     * @return Rent[]
     */
    public function findReport(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && $tenant){
            $query = $query
                ->join('r.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant->getId());
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('r.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('r.contract', 'cr')
                ->join('cr.rental', 'rentl')
                ->join('rentl.house', 'h')
                ->andWhere('LOWER(h.nom) LIKE :codeH')
                ->setParameter('codeH', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->join('r.contract', 'c')
                ->join('c.rental', 'ren')
                ->join('ren.house', 'ho')
                ->join('ho.owner', 'own')
                ->andWhere('LOWER(own.nom) LIKE :codeO')
                ->setParameter('codeO', '%'.$this->type->trim($data->autre).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('r.mois >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('r.mois <= :dateF')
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
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(r.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$this->type->trim($data->etat)])
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->join('r.invoice', 'i')
                ->andWhere('i.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->join('r.invoice', 'i')
                ->andWhere("i.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('r.mois', $this->type->trim($data->ordre))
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
     * @param \DateTime $dateDeb
     * @param \DateTime $dateFin
     * @param Agency $agency
     * @return Rent[]
     */
    public function findBoard(\DateTime $dateDeb, \DateTime $dateFin, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('r.contract', 'c')
            ->andWhere('c.etat <> :etatC')
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return Rent[]
     */
    public function findArrayBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('r.contract', 'c')
            ->andWhere('c.etat <> :etatC')
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        $query = $query
            ->andWhere('r.type <> :type')
            ->setParameter('type', Rent::TYPE['AVANCE'])
        ;
        $query = $query ->orderBy('r.id', 'DESC');
        return $query->getQuery()->setMaxResults(10)->getResult();
    }
    
    /**
     * @param Tenant $tenant
     * @param Agency $agency
     * @param string|null $etat
     * @param User|null $user
     * @return Rent[]
     */
    public function findByTenant(Tenant $tenant, Agency $agency, ?string $etat, ?User $user)
    {
        $query = $this->createQueryBuilder('r')
            ->join('r.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
            ->andWhere('r.agency = :agency')
            ->setParameter('agency', $agency)
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.contract', 'C')
                ->leftJoin('C.rental', 'R')
                ->leftJoin('R.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat)){
            $query = $this->createQueryBuilder('r')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$etat])
            ;
        }

        return $query ->orderBy('r.date','DESC')->getQuery()->getResult();
    }
    
    /**
     * @param object $data
     * @param Tenant|null $tenant
     * @param User|null $user
     * @param Agency $agency
     * @return Rent[]
     */
    public function findFilter(object $data, ?Tenant $tenant, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.contract', 'c')
            ->leftJoin('c.rental', 're')
            ->leftJoin('r.invoice', 'i')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('re.house', 'h')
            ->join('h.owner', 'o')
            ->andWhere('c.etat <> :etatC')
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;
        if(isset($tenant) && $tenant){
            $query = $query
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant->getId());
            ;
        }
        if(isset($data->contract) && TypeVariable::is_not_null($data->contract) && $data->contract){
            $query = $query
                ->andWhere('c.id = :uuidH')
                ->setParameter('uuidH', $data->contract);
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :uuidH')
                ->setParameter('uuidH', $data->bien);
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('h.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('r.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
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
                ->andWhere('r.date <= :dateF')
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
                ->andWhere('LOWER(i.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(re.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            if ($data->etat === "IMPAYE_ATTENTE_EN_COURS") {
                $query = $query
                    ->andWhere('i.etat IN (:etats)')
                    ->setParameter('etats', ['IMPAYE', 'ATTENTE', 'EN COURS']);
                ;
            } else {
                $query = $query
                    ->andWhere('i.etat = :etat')
                    ->setParameter('etat', $this->type->trim($data->etat))
                ;
            }
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('i.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("i.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('r.mois', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        if (isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle) {
            $query = $query
                ->andWhere('c.code = :libelle')
                ->setParameter('libelle', $data->libelle);
        }

        
        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Agency $agency
     * @param string $uuid
     * @return Rent[]
     */
    public function withPenality(Agency $agency, string $uuid)
    {
        $query = $this->agency($agency);
        $query
            ->andWhere('r.uuid = :uuid')
            ->setParameter('uuid', $uuid)
            ->andWhere('r.penality is not NULL')
            ->orderBy('r.id', 'ASC')
            ->setMaxResults(30)
        ;
        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Owner $owner
     * @param Agency $agency
     * @param string|null $etat
     * @param User|null $user
     * @return Rent[]
     */
    public function findByOwner(Owner $owner, Agency $agency)
    {
        $query = $this->createQueryBuilder('r')
            ->join('r.contract', 'c')
            ->leftJoin('c.rental', 'rental')
            ->leftJoin('rental.house', 'h')
            ->andWhere('h.owner = :owner')
            ->setParameter('owner', $owner->getId())
            ->andWhere('r.agency = :agency')
            ->setParameter('agency', $agency)
        ;

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('r')
                ->andWhere('r.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('r');
    }

    public function findDuplicatedRents(string $type, string $mois)
    {
        $qb = $this->createQueryBuilder('r');

        $subQuery = $this->createQueryBuilder('r2')
            ->select('MIN(r2.id)')
            ->where('r2.type = :type')
            ->andWhere('r2.deletedAt is NULL')
            ->andWhere('r2.createBy is NULL')
            ->andWhere('r2.mois = :mois')
            ->groupBy('r2.contract')
            ->having('COUNT(r2.id) > 1')
            ->setParameters([
                'type' => $type,
                'mois' => $mois
            ]);

        $qb->where($qb->expr()->in('r.id', $subQuery->getDQL()))
            ->setParameters($subQuery->getParameters())
            ->setMaxResults(10000)
            ->orderBy('r.contract', 'ASC');

        return $qb->getQuery()->getResult();
    }
}