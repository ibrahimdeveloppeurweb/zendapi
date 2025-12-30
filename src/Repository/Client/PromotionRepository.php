<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Promotion;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Promotion|null find($id, $lockMode = null, $lockVersion = null)
 * @method Promotion|null findOneBy(array $criteria, array $orderBy = null)
 * @method Promotion[]    findAll()
 * @method Promotion[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PromotionRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Promotion::class);
    }

    /**
    * @return integer Returns an number of Promotion objects
    */
    public function findRowBoard($dateDeb, $dateFin, $agency, $operation)
    {
        $query = $this->agency($agency);
        // if ($operation === 'COUNT') {
        //     $query = $this->agency($agency)->select('COUNT(p.uuid)');
        // }
        // if ($operation === 'SUM'){
        //     $query = $this->agency($agency)->select('SUM(p.chiffreAff) as montant');
        // }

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
        return $query->getQuery()->getResult();
        
    }

    /**
    * @return integer Returns an number of Promotion objects
    */
    public function findCountBoard($dateDeb, $dateFin, $agency, $operation)
    {
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(p.uuid)');
        }
        if ($operation === 'SUM'){
            $query = $this->agency($agency)->select('SUM(p.chiffreAff) as montant');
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
        return (int)$query->getQuery()->getSingleScalarResult();
        
    }
    

    /**
    * @return Promotion[] Returns an array of Promotion objects
    */
    public function findArrayBoard($dateDeb, $dateFin, $agency)
    {
        $query = $this->agency($agency);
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
        return $query->getQuery()->getResult();
        
    }

    /**
    * @return Promotion[] Returns an array of Promotion objects
    */
    public function findFilter($data, $agency,?Promotion $promotion=null)
    {
        $query = $this->agency($agency);
        if(isset($promotion) && $promotion){
            $query = $query
                ->join('p.parent', 'parent')
                ->andWhere('parent.id = :uuid')
                ->setParameter('uuid', $promotion->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(p.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$this->type->trim($data->name).'%')
            ;
        }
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
                ->andWhere('LOWER(p.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.libelle', $this->type->trim($data->ordre))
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
    //  * @return Promotion[] Returns an array of Promotion objects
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
    public function findOneBySomeField($value): ?Promotion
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