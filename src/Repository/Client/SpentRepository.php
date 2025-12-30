<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Spent;
use App\Entity\Client\Treasury;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Spent|null find($id, $lockMode = null, $lockVersion = null)
 * @method Spent|null findOneBy(array $criteria, array $orderBy = null)
 * @method Spent[]    findAll()
 * @method Spent[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SpentRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Spent::class);
    }

    /**
     * @return Spent[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->andWhere('s.etat = :etat')
            ->setParameter('etat', Spent::ETAT['INVALIDE'])
        ;

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer toutes les depenses liees a un bien et NON REVERSE
     * @param House $house
     * @param Agency $agency
     * @return Spent[]
     */
    public function findByHouse(House $house, Agency $agency, ?string $reverse)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('s.house', 'h')
            ->andWhere('h.id = :uuid')
            ->andWhere('s.type = :type')
            ->andWhere('s.etat = :etat')
            ->setParameter('uuid', $house->getId())
            ->setParameter('etat', Spent::ETAT['VALIDE'])
            ->setParameter('type', Spent::TYPE['PROPRIETAIRE'])
        ;
        if(isset($reverse) && TypeVariable::is_not_null($reverse)) {
            $query = $query
                ->andWhere('s.reverse = :reverse')
                ->setParameter('reverse', Spent::REVERSE['NON'])
            ;
        }
        $query = $query->orderBy('s.createdAt', 'DESC');
        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer toutes les depenses liees a un proprietaire et NON REVERSE
     * @param Owner $owner
     * @param Agency $agency
     * @return Spent[]
     */
    public function findByOwner(Owner $owner, Agency $agency, ?string $reverse)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('s.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('o.id = :uuid')
            ->setParameter('uuid', $owner->getId())
            ->andWhere('s.etat = :etat')
            ->setParameter('etat', Spent::ETAT['VALIDE'])
            ->andWhere('s.type = :type')
            ->setParameter('type', Spent::TYPE['PROPRIETAIRE'])
        ;
        if(isset($reverse) && TypeVariable::is_not_null($reverse)) {
            $query = $query
                ->andWhere('s.reverse = :reverse')
                ->setParameter('reverse', Spent::REVERSE['NON'])
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
    * @return float Returns an number of Spent objects
    */
    public function findBySum(Day $day, Agency $agency)
    {
        $query = $this->agency($agency)->select('SUM(s.montant) as montant');
        $query = $query
            ->join('s.day', 'd')
            ->andWhere('d.id = :uuid')
            ->setParameter('uuid', $day->getId())
        ;

        $query = $query->andWhere('s.skipped = :skipped')
            ->setParameter('skipped', false);
        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * Somme ou nombre de depense effectue dans une caisse ou non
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
            $query = $this->agency($agency)->select('SUM(s.montant) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(s.uuid)');
        }
        if(isset($treasury) && $treasury ){
            $query = $query
                ->join('s.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query
            ->andWhere('s.status = :status')
            ->setParameter('status', Spent::STATUS['CONFIRMER'])
        ;

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Spent[] Returns an array of Spent objects
    */
    public function findByDate($agency, $treasury, $dateDeb, $dateFin, $etat, $status)
    {
        $query = $this->agency($agency);
        if(isset($treasury,) && $treasury){
            $query = $query
                ->join('s.treasury','t')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($etat) && $etat){
            $query = $query
                ->andWhere('s.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if(isset($status) && $status){
            $query = $query
                ->andWhere('s.status <> :status')
                ->setParameter('status', $status)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
            ->andWhere('s.date <= :dateF')
            ->setParameter('dateF', $dateFin)
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
    * @return Spent[] Returns an array of Spent objects
    */
    public function findFilter($data, $treasury, $agency)
    {
        $query = $this->agency($agency);
        
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('s.treasury','t')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('s.treasury','t')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('s.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD',  $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($data->create);
            $query = $query
                ->andWhere("s.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('s.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("s.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(s.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('s.date', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            $etat = $data->etat === "VALIDER" ? "VALIDE" : "INVALIDE";
            $query = $query
                ->andWhere('s.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if (isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie) {
            $query = $query
                ->andWhere('s.type = :type')
                ->setParameter('type', $data->categorie)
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
            return $this->createQueryBuilder('s')
                ->andWhere('s.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('s');
    }

    // /**
    //  * @return Spent[] Returns an array of Spent objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Spent
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}