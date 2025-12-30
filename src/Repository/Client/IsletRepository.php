<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Client\Islet;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Islet|null find($id, $lockMode = null, $lockVersion = null)
 * @method Islet|null findOneBy(array $criteria, array $orderBy = null)
 * @method Islet[]    findAll()
 * @method Islet[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class IsletRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Islet::class);
        $this->type = $type;
    }

    /**
    * @return Islet[] Returns an array of Islet objects
    */
    public function findFilter($data, $subdivision, $agency)
    {
        $query = $this->agency($agency);
        if(isset($subdivision) && $subdivision){
            $query = $query
                ->join('i.subdivision', 's')
                ->andWhere('s.id = :uuid')
                ->setParameter('uuid', $subdivision)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('i.subdivision', 's')
                ->andWhere('LOWER(s.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('ticreateBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('i.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('i.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("i.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('LOWER(i.numero) LIKE :numero')
                ->setParameter('numero', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(i.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $etat = $data->etat === 'true' ? true : false;
            $query = $query
                ->andWhere('LOWER(i.espace) = :espace')
                ->setParameter('espace', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('i.numero', $this->type->trim($data->ordre))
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
        return $this->createQueryBuilder('i')
            ->andWhere('i.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Islet[] Returns an array of Islet objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('i.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Islet
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}