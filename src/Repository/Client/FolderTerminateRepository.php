<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\FolderTerminate;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method FolderTerminate|null find($id, $lockMode = null, $lockVersion = null)
 * @method FolderTerminate|null findOneBy(array $criteria, array $orderBy = null)
 * @method FolderTerminate[]    findAll()
 * @method FolderTerminate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FolderTerminateRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, FolderTerminate::class);
    }

    /**
     * @return FolderTerminate[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('f.folder', 'fo')
            ->leftJoin('fo.houses', 'h')
            ->leftJoin('h.house', 'ho')
            ->leftJoin('h.lot', 'l')
            ->leftJoin('l.islet', 'is')
            ->leftJoin('h.home', 'hom')
            ->leftJoin('hom.promotion', 'pr')
            ->leftJoin('is.subdivision', 'sub')
            ->leftJoin('ho.validateurs', 'v1')
            ->leftJoin('sub.validateurs', 'v2')
            ->leftJoin('pr.validateurs', 'v3')
            ->andWhere('f.etat = :etat')
            ->setParameter('etat', FolderTerminate::ETAT['INVALIDE'])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('v1.id = :uuid OR v2.id = :uuid OR v3.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
    * @return FolderTerminate[] Returns an array of FolderTerminate objects
    */
    public function findFilter($data, $customer, $agency)
    {
        $query = $this->agency($agency);

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('f.folder', 'fo')
                ->andWhere('LOWER(fo.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->name).'%')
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
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere("f.etat = :etat")
                ->setParameter('etat', $this->type->trim($data->create))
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
                ->orderBy('f.createdAt', $this->type->trim($data->ordre))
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
        return $this->createQueryBuilder('f')
            ->andWhere('f.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }


    // /**
    //  * @return FolderTerminate[] Returns an array of FolderTerminate objects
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
    public function findOneBySomeField($value): ?FolderTerminate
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