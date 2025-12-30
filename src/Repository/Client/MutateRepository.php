<?php

namespace App\Repository\Client;

use App\Entity\Client\Mutate;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Mutate|null find($id, $lockMode = null, $lockVersion = null)
 * @method Mutate|null findOneBy(array $criteria, array $orderBy = null)
 * @method Mutate[]    findAll()
 * @method Mutate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MutateRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Mutate::class);
        $this->type = $type;
    }

    /**
    * @return Mutate[] Returns an array of Mutate objects
    */
    public function findByCustomer($agency, $customer)
    {
        $query = $this->agency($agency);

        if(isset($customer) && $customer){
            $query = $query
                ->join('m.folder', 'f')
                ->join('f.customer', 'c')
                ->andWhere('c.uuid = :uuid')
                ->setParameter(':uuid', $customer)
            ;
        }
        
        return $query->getQuery()->getResult();
    }

    /**
    * @return Mutate[] Returns an array of Mutate objects
    */
    public function findFilter($data, $customer, $agency)
    {
        $query = $this->agency($agency);
        if($customer){
            $query = $query
                ->join('m.folder', 'fc')
                ->join('fc.customer', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter(':uuid', $customer->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('m.folder', 'f')
                ->andWhere('LOWER(f.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('m.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('m.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('m.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("m.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere("m.etat = :etat")
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('m.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("m.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(m.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('m.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        
        return $query->getQuery()->getResult();
    }
    
    public function agency($agency)
    {
        return $query = $this->createQueryBuilder('m')
            ->andWhere('m.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Mutate[] Returns an array of Mutate objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('m.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Mutate
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}