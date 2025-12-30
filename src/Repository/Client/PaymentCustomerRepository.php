<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Treasury;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\PaymentCustomer;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method PaymentCustomer|null find($id, $lockMode = null, $lockVersion = null)
 * @method PaymentCustomer|null findOneBy(array $criteria, array $orderBy = null)
 * @method PaymentCustomer[]    findAll()
 * @method PaymentCustomer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PaymentCustomerRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, PaymentCustomer::class);
    }
    
    /**
     * @return PaymentCustomer[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.invoice', 'i')
            ->leftJoin('i.folder', 'f')
            ->leftJoin('f.houses', 'h')
            ->leftJoin('h.house', 'ho')
            ->leftJoin('h.lot', 'l')
            ->leftJoin('l.islet', 'is')
            ->leftJoin('h.home', 'hom')
            ->leftJoin('hom.promotion', 'pr')
            ->leftJoin('pr.parent', 'par')
            ->leftJoin('is.subdivision', 'sub')
            ->leftJoin('ho.validateurs', 'v')
            ->leftJoin('sub.validateurs', 'v1')
            ->leftJoin('pr.validateurs', 'v2')
            ->leftJoin('par.validateurs', 'v3')
            ->andWhere('p.etat = :etat OR p.etat = :etat2')
            ->setParameter('etat', PaymentCustomer::ETAT['INVALIDE'])
            ->setParameter('etat2', PaymentCustomer::ETAT['ATTENTE'])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('v.id = :uuid OR v1.id = :uuid OR v2.id = :uuid OR v3.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
    * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
    */
    public function findReport($data, $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere("p.etat = :etat")
            ->setParameter('etat', PaymentCustomer::ETAT['VALIDE'])
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('p.invoice', 'i')
                ->join('i.folder', 'f')
                ->join('f.customer', 'c')
                ->andWhere('LOWER(c.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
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
    * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
    */
    public function findBoard($dateDeb, $dateFin, $agency, $verif, $name, $motif, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('p.invoice', 'i')
            ->join('i.folder', 'f')
            ->join('p.invoice', 'inv')
            ->join('f.houses', 'h')
            ->join('h.home', 'ho')
            ->join('ho.promotion', 'pr')
            ->join('f.houses', 'hou')
            ->join('hou.lot', 'l')
            ->join('l.islet', 'il')
            ->join('il.subdivision', 's')
            ->andWhere('f.motif = :motif')
            ->setParameter('motif', $motif)
            ->andWhere('p.etat <= :etat')
            ->setParameter('etat', PaymentCustomer::ETAT['VALIDE'])
        ;
        if(isset($dateDeb) && $dateDeb){
            $dateD = $verif ? new \DateTime($dateDeb) : $dateDeb;
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            if ($motif === FolderCustomer::MOTIF['MAISON']) {
                $query = $query
                    ->andWhere('p.id = :promotionId')
                    ->setParameter('promotionId', $data->name)
                ;
            }
            if ($motif === FolderCustomer::MOTIF['LOT']) {
                $query = $query
                    ->andWhere('s.id = :subdivisionId')
                    ->setParameter('subdivisionId', $data->name)
                ;
            }
        }
        if(isset($dateFin) && $dateFin){
            $dateF = $verif ? new \DateTime($dateFin) : $dateFin;
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
    * @return float Returns an number of PaymentCustomer objects
    */
    public function findBySum($day, $agency, $compte)
    {
        $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        $query = $query
            ->join('p.day', 'd')
            ->andWhere('d.id = :uuid')
            ->setParameter('uuid', $day->getId())
        ;
        if(isset($compte) && $compte){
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
     * Somme ou nombre de paiement client effectue dans une caisse ou non
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Treasury|null $treasury
     * @param Agency $agency
     * @param string $operation
     * @return float
     */
    public function findBoardTreasury(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Treasury $treasury, Agency $agency, string $operation)
    {
        if ($operation === 'SUM') {
            $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(p.uuid)');
        }
        if(isset($treasury) && $treasury ){
            $query = $query
                ->join('p.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query
            ->andWhere('p.etat = :etat')
            ->setParameter('etat', PaymentCustomer::ETAT['VALIDE'])
            ->andWhere('p.status = :status')
            ->setParameter('status', PaymentCustomer::STATUS['CONFIRMER'])
        ;

        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
    * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
    */
    public function findFilterByTreasury($data, $treasury, $agency)
    {
        $query = $this->agency($agency);

        if(isset($treasury) && $treasury){
            $query = $query
                ->join('p.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury)
                ->andWhere('p.status = :status')
                ->setParameter('status', PaymentCustomer::STATUS['CONFIRMER'])
            ;
        }
        if(isset($data->name) && $data->name){
            $query = $query
                ->join('p.treasury', 't')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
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
                ->setParameter('code', '%'.$data->code.'%')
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
                ->setParameter('min', $data->min)
            ;
        }
        if(isset($data->max) && $data->max){
            $query = $query
                ->andWhere("p.montant <= :max")
                ->setParameter('max', $data->max)
            ;
        }
        if(isset($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.date', $data->ordre)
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
    * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
    */
    public function findByDate($agency, $dateDeb, $dateFin, $etat, $status, $user)
    {
        $query = $this->agency($agency);
        if(isset($etat) && $etat && $etat !== "null"){
            $query = $query
            ->andWhere('p.etat = :etat')
            ->setParameter('etat', $etat)
            ;
        }
        if(isset($status) && $status && $status !== "null"){
            $query = $query
                ->andWhere('p.status <> :status')
                ->setParameter('status', $status)
            ;
        }
        if(isset($dateDeb) && $dateDeb && $dateDeb !== "null"){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin && $dateFin !== "null"){
            $query = $query
            ->andWhere('p.date <= :dateF')
            ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($user) && $user && $user !== "null"){
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username')
                ->setParameter('username', '%'.$user.'%')
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
    * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
    */
    public function findByCustomer($customer, $agency)
    {
        $query = $this->agency($agency);
        $query
            ->join('p.invoice', 'i')
            ->join('i.folder', 'f')
            ->join('f.customer', 'c')
            ->andWhere('c.id = :uuid')
            ->setParameter('uuid', $customer->getId())
        ;

        return $query->getQuery()->getResult();
    }

    /**
    * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
    */
    public function findFilter($data, $customer, $agency)
    {
        $query = $this->agency($agency);

        if(isset($customer) && $customer){
            $query = $query
                ->join('p.invoice', 'i')
                ->join('i.folder', 'f')
                ->join('f.customer', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $customer)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('p.invoice', 'i')
                ->join('i.folder', 'f')
                ->andWhere('LOWER(f.code) LIKE :Fcode')
                ->setParameter('Fcode', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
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
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(p.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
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
    //  * @return PaymentCustomer[] Returns an array of PaymentCustomer objects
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
    public function findOneBySomeField($value): ?PaymentCustomer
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