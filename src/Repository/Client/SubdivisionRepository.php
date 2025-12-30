<?php

namespace App\Repository\Client;

use App\Entity\Client\Subdivision;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Subdivision|null find($id, $lockMode = null, $lockVersion = null)
 * @method Subdivision|null findOneBy(array $criteria, array $orderBy = null)
 * @method Subdivision[]    findAll()
 * @method Subdivision[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SubdivisionRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Subdivision::class);
    }

        /**
    * @return integer Returns an number of Subdivision objects
    */
    public function findRowBoard($dateDeb, $dateFin, $agency, $operation)
    {
        $query = $this->agency($agency);
        
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('s.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('s.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        
        return $query->getQuery()->getResult();
    }

    /**
    * @return integer Returns an number of Subdivision objects
    */
    public function findCountBoard($dateDeb, $dateFin, $agency, $operation)
    {
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(s.uuid)');
        }else{
            $query = $this->agency($agency)->select('SUM(s.valeur) as montant');
        }

        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('s.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('s.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult() ;
    }

    /**
    * @return Subdivision[] Returns an array of Subdivision objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->agency($agency);
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(s.nom) LIKE :nom')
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
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("s.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(s.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(s.etat) = :etat')
                ->setParameter('etat', Subdivision::ETAT[$this->type->trim($data->etat)])
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(s.type) = :type')
                ->setParameter('type', Subdivision::TYPE[$this->type->trim($data->categorie)])
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('s.nom', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('s.valeur >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("s.valeur <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($this->type->trim($data->count))
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    public function agency($agency)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Subdivision[] Returns an array of Subdivision objects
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
    public function findOneBySomeField($value): ?Subdivision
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