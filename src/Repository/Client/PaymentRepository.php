<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Client\Rent;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Entity\Client\Contract;
use App\Entity\Client\Treasury;
use App\Entity\Client\ShortContract;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Payment|null find($id, $lockMode = null, $lockVersion = null)
 * @method Payment|null findOneBy(array $criteria, array $orderBy = null)
 * @method Payment[]    findAll()
 * @method Payment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PaymentRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Payment::class);
    }
    
    /**
     * @param string|null $etat
     * @param Agency $agency
     * @param Contract|null $contract
     * @return Payment[]
     */
    public function findByFilterRepayment(?Agency $agency, ?Contract $contract=null, $dateD=null, $dateF)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->andWhere('p.etat = :etat')
            ->andWhere('p.annuler = :annuler')
            ->andWhere('p.reverse = :reverse')
            ->setParameter('etat', Payment::ETAT["VALIDE"])
            ->setParameter('reverse', Payment::REVERSE['NON'])
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;
        if(isset($contract) && TypeVariable::is_not_null($contract) && $contract){
            $query = $query
                ->leftJoin('i.contract', 'c')
                ->andWhere('c.id = :cUuid')
                ->setParameter('cUuid', $contract->getId())
            ;
        }
        if(isset($dateD) && TypeVariable::is_not_null($dateD)){
            $debut = new \DateTime($dateD);
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $debut)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($dateF)){
            $fin = new \DateTime($dateF);
            $query = $query
                ->andWhere('p.createdAt >= :dateDF')
                ->setParameter('dateF', $fin)
            ;
        }
        $query = $query->orderBy('p.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * @return Payment[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->leftJoin('i.contract', 'c')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.validateurs', 'v')
            ->leftJoin('h.attribuates', 'at')
            ->leftJoin('at.user', 'u')
            ->andWhere('p.etat = :etat')
            ->andWhere('c.etat = :etatC')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('etat', Payment::ETAT['INVALIDE'])
            ->setParameter('annuler', Payment::ANNULER['NON'])
            ->setParameter('etatC', Contract::ETAT['ACTIF'])
        ;
        if (!$user->getIsFirst()) {
            if(isset($user) && TypeVariable::is_not_null($user) && $user){
                $query = $query
                    ->andWhere('v.id = :uuid OR u.id = :uuid')
                    ->setParameter('uuid', $user->getId())
                ;
            }
        }      
        $query = $query->orderBy('p.id', 'DESC') ;
        return $query->getQuery()->getResult();
    }
    
    /**
     * @return Payment[]
     */
    public function findByToDay()
    {

        $query = $this->createQueryBuilder('p');
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->andWhere('i.type = :type')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('type', Invoice::TYPE['LOYER'])
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;

        $query = $query->orderBy('p.id', 'DESC') ;
        return $query->getQuery()->getResult();
    }

    /**
     * @param \DateTime $dateDeb
     * @param \DateTime $dateFin
     * @param Agency $agency
     */
    public function findOwnerBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, Agency $agency, $owner, $data, $operation='COUNT')
    {
        if(isset($operation) && TypeVariable::is_not_null($operation) && $operation && $operation == 'SUM'){
            $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        }else{
            $query = $this->agency($agency)->select('COUNT(p.uuid)');
        }

        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->leftJoin('i.rent', 'r')
            ->leftJoin('r.contract', 'c')
            ->leftJoin('c.rental', 're')
            ->leftJoin('re.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('c.etat <> :etatC')
            ->andWhere('i.etat <> :rentEtat')
            ->andWhere('r.type = :rentType')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('rentType', Rent::TYPE['LOYER'])
            ->setParameter('etatC', Contract::ETAT['RESILIE'])
            ->setParameter('annuler', Payment::ANNULER['NON'])
            ->setParameter('rentEtat', Invoice::ETAT['ATTENTE']);
        ;
        if(isset($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('re.id = :autreId')
                ->setParameter('autreId', $data->autre)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('p.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('p.id', 'DESC') ;
        if(isset($operation) && TypeVariable::is_not_null($operation) && $operation && $operation == 'SUM'){
            return (float)$query->getQuery()->getSingleScalarResult();
        }else{
            return (int)$query->getQuery()->getSingleScalarResult();
        }
    }

    /**
     * Recuperer un paiement si il vous est attribuer
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Agency|null $agency
     * @return Payment[]
     */
    public function findByAttribution(?User $user, $data, $agency, ?Tenant $tenant = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;

        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->leftJoin('p.invoice', 'i')
                ->leftJoin('i.contract', 'c')
                ->leftJoin('i.groupedContract', 'gc')
                ->leftJoin('c.tenant', 't')
                ->leftJoin('gc.tenant', 'te')
                ->andWhere('t.id = :uuid OR te.id = :uuid')
                ->setParameter('uuid', $tenant->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('p.invoice', 'in')
                ->leftJoin('in.contract', 'co')
                ->leftJoin('in.groupedContract', 'gco')
                ->leftJoin('co.rental', 'r')
                ->leftJoin('gco.rental', 're')
                ->leftJoin('r.house', 'ho')
                ->leftJoin('re.house', 'hou')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('hou.attribuates', 'att')
                ->leftJoin('at.user', 'u')
                ->leftJoin('att.user', 'us')
                ->andWhere('u.id = :user OR us.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
            $query = $query->setMaxResults(30)  ;
        }

        $query = $query->orderBy('p.id', 'DESC') ;
        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer le montant des paiements en fonction du mode de paiement dans une periode
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param Agency|null $agency
     * @param string $mode
     * @return float
     */
    public function findAmountByModeBoard(?\DateTime $dateD, ?\DateTime $dateF, ?Agency $agency, string $mode)
    {
        $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        $query = $query
            ->join('p.invoice', 'inv')
            ->join('inv.contract', 'c')
            ->andWhere('c.etat = :etatC')
            ->setParameter('etatC', Contract::ETAT['ACTIF'])
            ->andWhere('p.etat = :etat')
            ->setParameter('etat', Payment::ETAT['VALIDE'])
            ->andWhere('p.status = :status')
            ->setParameter('status', Payment::STATUS['CONFIRMER'])
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;
        if(isset($mode) && TypeVariable::is_not_null($mode) && $mode) {
            if($mode === 'ESPECE') {
                $query = $query
                    ->andWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['ESPECE'])
                ;
            } elseif($mode === 'CHEQUE') {
                $query = $query
                    ->andWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['CHEQUE'])
                ;
            } elseif($mode === 'MOBILE') {
                $query = $query
                    ->andWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['MOBILE MONEY'])
                    ->orWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['WAVE'])
                    ->orWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['ORANGE'])
                    ->orWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['MTN'])
                    ->orWhere('p.mode = :mode')
                    ->setParameter('mode', Payment::MODE['MOOV'])
                ;
            }
        }
        if(isset($dateD) && TypeVariable::is_not_null($dateD) && $dateD){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($dateF) && $dateF){
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
     * Rapport des paiements
     * @param object $data
     * @param Agency $agency
     * @return Payment[]
     */
    public function findReport(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->leftJoin('i.contract', 'c')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        $query = $query
            ->andWhere('p.annuler = :annuler')
            ->andWhere('c.etat <> :etatContrat')
            ->setParameter('annuler', Payment::ANNULER['NON'])
            ->setParameter('etatContrat', Contract::ETAT['RESILIE']);
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        };
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('p.date <= :dateF')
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
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(i.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('p.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("p.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.id', $this->type->trim($data->ordre))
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
     * 
     * @param object $data
     * @param Agency $agency
     * @return Payment[]
     */
    public function findOwnerReport(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('p.invoice', 'inv')
            ->join('inv.contract', 'c')
            ->andWhere('c.etat <> :etatC')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('c.rental', 'r')
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('LOWER(o.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('c.rental', 're')
                ->join('re.house', 'ho')
                ->andWhere('LOWER(ho.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('p.date <= :dateF')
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
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->join('c.rental', 'ren')
                ->join('ren.house', 'hou')
                ->andWhere('LOWER(hou.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('p.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("p.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.date', $this->type->trim($data->ordre))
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
     * Somme des paiements effectue par journee en fonction du type de compte
     * @param Day $day
     * @param Agency $agency
     * @param string|null $compte
     * @return float
     */
    public function findBySum(Day $day, Agency $agency, ?string $compte)
    {
        $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        $query = $query
            ->join('p.day', 'd')
            ->andWhere('d.id = :uuid')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('uuid', $day->getId())
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;
        if(isset($compte) && TypeVariable::is_not_null($compte) && $compte){
            $query = $query
                ->andWhere('p.compte = :compte')
                ->setParameter('compte', $compte)
            ;
        }

        $query = $query->andWhere('p.skipped = :skipped')
            ->setParameter('skipped', false);
        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * Somme ou nombre de paiement effectue dans une caisse ou non
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param Treasury|null $treasury
     * @param Agency $agency
     * @param string $operation
     * @return float
     */
    public function findBoardTreasury(?\DateTime $dateD, ?\DateTime $dateF, ?Treasury $treasury, Agency $agency, string $operation)
    {
        if ($operation === 'SUM') {
            $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(p.uuid)');
        }
        $query = $query
            ->join('p.invoice', 'inv')
            ->join('inv.contract', 'c')
            ->andWhere('c.etat <> :etatC')
            ->setParameter('etatC', Contract::ETAT['RESILIE'])
            ->andWhere('p.etat = :etat')
            ->setParameter('etat', Payment::ETAT['VALIDE'])
            ->andWhere('p.status = :status')
            ->setParameter('status', Payment::STATUS['CONFIRMER'])
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON']);
        ;
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('p.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
     * Liste des paiements confirme dans une caisse
     * @param object $data
     * @param Treasury|null $treasury
     * @param Agency $agency
     * @return Payment[]
     */
    public function findFilterByTreasury(object $data, ?Treasury $treasury, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('p.invoice', 'inv')
            ->join('inv.contract', 'c')
            ->andWhere('c.etat <> :etatC')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;

        if(isset($treasury) && $treasury){
            $query = $query
                ->join('p.treasury', 'tr')
                ->andWhere('tr.id = :uuid')
                ->setParameter('uuid', $treasury)
                ->andWhere('p.status = :status')
                ->setParameter('status', Payment::STATUS['CONFIRMER'])
            ;
        }
        if(isset($data->name) && $data->name){
            $query = $query
                ->join('p.treasury', 'tre')
                ->andWhere('LOWER(tre.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->ordre).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }$this->type->trim($data->ordre);
        if(isset($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("p.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(p.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && $data->etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && $data->min){
            $query = $query
                ->andWhere('p.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && $data->max){
            $query = $query
                ->andWhere("p.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.date', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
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
     * @return Payment[]
     */
    public function findByDate(Agency $agency, ?\DateTime $dateD, ?\DateTime $dateF, ?string $etat, ?string $status, ?string $user, ?User $userE)
    {
        $query = $this->agency($agency);
        $query 
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON']);
        if(isset($userE) && TypeVariable::is_not_null($userE) && $userE && $userE->getIsRoot() == false){
            $query = $query
                ->leftJoin('p.invoice', 'in')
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
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if(isset($status) && TypeVariable::is_not_null($status) && $status){
            $query = $query
                ->andWhere('p.status <> :status')
                ->setParameter('status', $status)
            ;
        }
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username')
                ->setParameter('username', '%'.$user.'%')
            ;
        }
        return $query->orderBy('p.id', 'DESC')->getQuery()->getResult();
    }

        /**
     * Compte de le nombre de paiement sur une periode en fonction du type, et du locataire
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param string|null $type
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return Payment[]
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?string $type, ?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->leftJoin('i.contract', 'c')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        };
        // if(isset($type) && TypeVariable::is_not_null($type) && $type && $type !== 'TOUT'){
        //     $query = $query
        //         ->join('p.invoice', 'iP')
        //         ->andWhere('LOWER(iP.type) = :type')
        //         ->setParameter('type', $type)
        //     ;
        // }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('p.date <= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('p.date >= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }

        return $query->getQuery()->getResult();
    }


    /**
     * Compte de le nombre de paiement sur une periode en fonction du type, et du locataire
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param string|null $type
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?string $type, ?Agency $agency, $data)
    {
        $query = $this->agency($agency)->select('COUNT(p.uuid)');
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->leftJoin('i.contract', 'c')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        };
        if(isset($type) && TypeVariable::is_not_null($type) && $type && $type !== 'TOUT'){
            $query = $query
                ->join('p.invoice', 'i')
                ->andWhere('LOWER(i.type) = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('p.date <= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('p.date >= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }

        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
     * Liste des paiements en fonction d'un locataire
     * @param User|null $user
     * @param Tenant $tenant
     * @param Agency $agency
     * @return Payment[]
     */
    public function findByTenant(Tenant $tenant, Agency $agency, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query
            ->join('p.invoice', 'i')
            ->leftjoin('i.contract', 'c')
            ->leftjoin('i.groupedContract', 'gc')
            ->leftjoin('c.tenant', 't')
            ->leftjoin('gc.tenant', 'te')
            ->andWhere('t.id = :uuid OR te.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;

        $query = $query->orderBy('p.createdAt', 'DESC') ;
        return $query->getQuery()->getResult();
    }

    /**
     * Filtre des paiements
     * @param object $data
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Agency $agency
     * @return Payment[]
     */
    public function findFilter(object $data, ?Tenant $tenant, Agency $agency, User $user=null)
    {
        
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.invoice', 'invo')
            ->leftJoin('invo.contract', 'c')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('invo.short', 's')
            // ->andWhere("c.etat <> :etatC OR s.etat <> :etatC")
            // ->setParameter('etatC', Contract::ETAT['RESILIE'])
            ->andWhere('p.annuler = :annuler')
            ->setParameter('annuler', Payment::ANNULER['NON'])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('h.attribuates', 'AT')
                ->leftJoin('AT.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($tenant) && $tenant){
            $query = $query
                ->leftJoin('c.tenant', 'tena')
                ->leftJoin('s.tenant', 'tenaS')
                ->andWhere("tena.id = :uuid OR tenaS.id = :uuid")
                ->setParameter('uuid', $tenant)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->leftJoin('c.tenant', 'te')
                ->leftJoin('s.tenant', 'teS')
                ->andWhere('LOWER(te.nom) LIKE :nom OR LOWER(teS.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $userId = (int) $data->user; // Conversion en entier
            $query = $query
                ->leftJoin('p.createBy', 'u')
                ->andWhere("u.id = :userId")
                ->setParameter('userId', $userId)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->leftJoin('h.owner', 'o')

                ->leftJoin('s.rental', 'res')
                ->leftJoin('res.house', 'hs')
                ->leftJoin('hs.owner', 'os')
                ->andWhere('o.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('LOWER(c.code) LIKE :Ccode OR LOWER(s.code) LIKE :Ccode')
                ->setParameter('Ccode', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $dateF->setTime(23, 59, 59);
            $query = $query
                ->andWhere('p.date <= :dateF')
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
                ->andWhere('LOWER(p.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $data->etat)
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(invo.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('p.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("p.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.date', $this->type->trim($data->ordre))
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
     * Filtre des paiements
     * @param object $data
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Agency $agency
     * @return Payment[]
     */
    public function 
    findAgent(object $data, ?Tenant $tenant, Agency $agency, User $agent=null)
    {
        $query = $this->agency($agency);
   
        if (isset($data->agent) && TypeVariable::is_not_null($data->agent) && $data->agent) {
            $query = $query
                    ->join('p.createBy', 'u')
                    ->andWhere('u.id = :uuidU')
                    ->setParameter('uuidU', $data->agent);
        }
       
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $dateD->setTime(0, 0, 0);
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $dateF->setTime(23, 59, 59);
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.date', $this->type->trim($data->ordre))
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
    //  * @return Payment[] Returns an array of Payment objects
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
    public function findOneBySomeField($value): ?Payment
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