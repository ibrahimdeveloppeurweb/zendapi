<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Treasury;
use App\Entity\Client\PaymentFunding;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method PaymentFunding|null find($id, $lockMode = null, $lockVersion = null)
 * @method PaymentFunding|null findOneBy(array $criteria, array $orderBy = null)
 * @method PaymentFunding[]    findAll()
 * @method PaymentFunding[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PaymentFundingRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, PaymentFunding::class);
    }

    /**
     * Somme ou nombre de paiement de demande de fonds effectue dans une caisse ou non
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
            ->setParameter('etat', PaymentFunding::ETAT['VALIDE'])
            ->andWhere('p.status = :status')
            ->setParameter('status', PaymentFunding::STATUS['CONFIRMER'])
        ;

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return float Returns an number of PaymentFunding objects
    */
    public function findBySum($day, $agency)
    {
        $query = $this->agency($agency)->select('SUM(p.montant) as montant');
        $query = $query
            ->join('p.day', 'd')
            ->andWhere('d.id = :uuid')
            ->setParameter('uuid', $day->getId())
        ;

        $query = $query->andWhere('p.skipped = :skipped')
            ->setParameter('skipped', false);
        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return PaymentFunding[] Returns an array of PaymentFunding objects
    */
    public function findByDate($agency, $treasury,$dateDeb, $dateFin, $etat, $status)
    {
        $query = $this->agency($agency);
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('p.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($etat) && $etat){
            $query = $query
            ->andWhere('p.etat = :etat')
            ->setParameter('etat', $etat)
            ;
        }
        if(isset($status) && $status){
            $query = $query
                ->andWhere('p.status <> :status')
                ->setParameter('status', $status)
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
        return $query->getQuery()->getResult();
    }

    /**
    * @return PaymentFunding[] Returns an array of PaymentFunding objects
    */
    public function findFilter($data, $construction, $treasury, $agency)
    {
        $query = $this->agency($agency);

        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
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
    * @return PaymentFunding[] Returns an array of PaymentFunding objects
    */
    public function findByConstruction($agency, $construction)
    {
        $query = $this->agency($agency);
        if($construction && isset($construction) && $construction ){
            $query = $query
                ->join('p.invoice', 'i')
                ->join('i.funding', 'f')
                ->join('f.construction', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $construction->getId())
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
    //  * @return PaymentFunding[] Returns an array of PaymentFunding objects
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
    public function findOneBySomeField($value): ?PaymentFunding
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