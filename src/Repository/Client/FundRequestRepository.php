<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Treasury;
use App\Entity\Client\FundRequest;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method FundRequest|null find($id, $lockMode = null, $lockVersion = null)
 * @method FundRequest|null findOneBy(array $criteria, array $orderBy = null)
 * @method FundRequest[]    findAll()
 * @method FundRequest[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FundRequestRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, FundRequest::class);
    }

    /**
     * @return FundRequest[]
     */

    public function findValidation(Agency $agency, User $user, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->where('f.agency = :agency')
            ->andWhere('f.valid = :valid')
            ->setParameter('agency', $agency)
            ->setParameter('valid', FundRequest::VALID['ATTENTE'])
        ;
        return $query->getQuery()->getResult();
    }
    

    /**
     * Somme ou nombre de demande de fonds effectue dans une caisse ou non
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
            $query = $this->agency($agency)->select('SUM(f.montantD) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(f.uuid)');
        }
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('f.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('f.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query
            ->andWhere('f.status = :status')
            ->setParameter('status', FundRequest::STATUS['TRANSMIS'])
            ->andWhere('f.valid = :valid')
            ->setParameter('valid', FundRequest::VALID['VALIDE'])
            ->andWhere('f.etat = :etat')
            ->setParameter('etat', FundRequest::ETAT['DECAISSER']) 
        ;
        return (float)$query->getQuery()->getSingleScalarResult();
    }
    

    /**
    * @return float Returns an number of FundRequest objects
    */
    public function findBySum($day, $agency)
    {
        $query = $this->agency($agency)->select('SUM(f.montantD) as montant');
        $query = $query
            ->join('f.day', 'd')
            ->andWhere('d.id = :uuid')
            ->setParameter('uuid', $day->getId())
            ->andWhere('f.etat = :etat')
            ->setParameter('etat', FundRequest::ETAT['DECAISSER'])
        ;

        $query = $query->andWhere('f.skipped = :skipped')
            ->setParameter('skipped', false);
        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return FundRequest[] Returns an array of FundRequest objects
    */
    public function findFilterByTreasury($data, $treasury, $agency)
    {
        $query = $this->agency($agency);

        if(isset($treasury) && $treasury){
            $query = $query
                ->join('f.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury)
                ->andWhere('f.status = :status')
                ->setParameter('status', FundRequest::STATUS['TRANSMIS'])
            ;
        }
        if(isset($data->name) && $data->name){
            $query = $query
                ->join('f.treasury', 't')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('f.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('f.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(f.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && $data->etat){
            $query = $query
                ->andWhere('f.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && $data->min){
            $query = $query
                ->andWhere('f.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && $data->max){
            $query = $query
                ->andWhere("f.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('f.date', $this->type->trim($data->ordre))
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
    * @return FundRequest[] Returns an array of FundRequest objects
    */
    public function findByDate($agency, $treasury, $dateDeb, $dateFin, $valid, $status)
    {
        $query = $this->agency($agency);
        if(isset($treasury,) && $treasury){
            $query = $query
                ->join('f.treasury','t')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($valid) && $valid){
            $query = $query
                ->andWhere('f.valid = :valid')
                ->setParameter('valid', $valid)
            ;
        }
        if(isset($status) && $status){
            $query = $query
                ->andWhere('f.status <> :status')
                ->setParameter('status', $status)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
            ->andWhere('f.date <= :dateF')
            ->setParameter('dateF', $dateFin)
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
    * @return FundRequest[] Returns an array of FundRequest objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->agency($agency);
        
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('f.treasury','t')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('f.treasury','t')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('f.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('f.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('f.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('f.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("f.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(f.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('f.date', $this->type->trim($data->ordre))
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
            return $this->createQueryBuilder('f')
                ->andWhere('f.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('f');
    }

    // /**
    //  * @return FundRequest[] Returns an array of FundRequest objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('f.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?FundRequest
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}