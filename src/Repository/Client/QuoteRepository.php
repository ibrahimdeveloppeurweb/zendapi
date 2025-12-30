<?php

namespace App\Repository\Client;

use App\Entity\Client\Quote;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Quote|null find($id, $lockMode = null, $lockVersion = null)
 * @method Quote|null findOneBy(array $criteria, array $orderBy = null)
 * @method Quote[]    findAll()
 * @method Quote[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class QuoteRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Quote::class);
    }

    /**
    * @return float Returns an number of Quote objects
    */
    public function findByMontantQuote($funding)
    {
        $query = $this->agency($funding->getAgency())->select('SUM(d.montant) as montant');
        if($funding){
            $query = $query
                ->join('d.construction', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $funding->getConstruction()->getId())
                ->andWhere("d.etat = :etat")
                ->setParameter('etat', Quote::ETAT['VALIDE'])
            ;
        }
        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Quote[] Returns an array of Quote objects
    */
    public function findFilter($data, $construction, $agency, $isBon = false)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('d.isBon = :isBon')
            ->setParameter('isBon', $isBon);
        if($construction){
            $query = $query
                ->join('d.construction', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $construction->getId())
            ;
        }
        if(isset($data->provider) && TypeVariable::is_not_null($data->provider) && $data->provider){
            $query = $query
                ->join('d.provider', 'provider')
                ->andWhere('provider.id = :pid')
                ->setParameter('pid', $data->provider)
            ;
        }
        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic){
            $query = $query
                ->join('d.trustee', 'trustee')
                ->andWhere('trustee.id = :pid')
                ->setParameter('pid', $data->syndic)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('d.construction', 'c')
                ->andWhere('LOWER(c.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('d.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('d.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('d.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("d.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(d.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(d.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(d.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('d.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("d.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('d.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {
            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('d.trustee', 'trustee1')
                    ->andWhere("trustee1 IS NULL")
                    ->andWhere("d.isBon = false");
            }else{
                $query = $query
                    ->join('d.trustee', 'trustee1')
                    ->andWhere("d.isBon = false");
            }
        }
     
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }

    public function findList($data, $agency)
    {
        $query = $this->agency($agency);

        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {

            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('d.trustee', 'trustee')
                    ->andWhere("trustee IS NULL")
                    ->andWhere("d.isBon = :isBon")
                    ->setParameter('isBon',$data->isBon);
            }else{
                $query = $query
                    ->join('d.trustee', 'trustee')
                    ->andWhere("d.isBon = :isBon")
                    ->setParameter('isBon',$data->isBon);
            }
        }
        $query = $query
            ->setMaxResults(10)
            ->orderBy("d.id", "DESC")
        ;
        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $query = $this->createQueryBuilder('d')
            ->andWhere('d.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Quote[] Returns an array of Quote objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('q.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Quote
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}