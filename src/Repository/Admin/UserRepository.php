<?php

namespace App\Repository\Admin;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository
{  
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, User::class);
        $this->type = $type;
    }

    /**
     * Liste des utilisateurs en fonction du service (ADMIN ou AGENCY)
     * @return User[] Returns an array of User objects
    */
    public function findByService($verif, $service, $agency)
    {
        $query = $this->createQueryBuilder('u');
        if ($verif === "ADMIN") {
            $query = $query->andWhere('u.admin IS NOT NULL');
        } elseif ($verif === "AGENCY" && $agency !== null) {
            $query = $query
                ->andWhere('u.agency IS NOT NULL')
                ->andWhere('u.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        if ($service && $service !== null && $service !== 'null') {
            $query
                ->join('u.service', 's')
                ->andWhere('s.nom LIKE :nom')
                ->setParameter('nom', '%'.$service.'%')
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * Liste des utilisateurs admin
     * @return User[] Returns an array of User objects
    */
    public function findByAdmin()
    {
        $query = $this->createQueryBuilder('u')
            ->andWhere('u.admin IS NOT NULL')
            ->setMaxResults(20)
        ;
        return $query->getQuery()->getResult();
    }

    /**
    * @return integer Returns an number of Contract objects
    */
    public function findCount($agency)
    {
        return $this->createQueryBuilder('user')
        ->select('COUNT(user.id)')        
        ->Where('user.agency = :agency')
        ->setParameter('agency', $agency)
        ->getQuery()
        ->getResult();       
    }

    /**
    * @return User[] Returns an array of User objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->createQueryBuilder('u');
        if ($agency) {
            $query = $query
                ->andWhere('u.agency IS NOT NULL')
                ->andWhere('u.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        } else {
            $query = $query->andWhere('u.admin IS NOT NULL');
        }

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(u.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('u.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('u.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("u.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('u.createBy', 'Use')
                ->andWhere('Use.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(u.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('u.nom', $this->type->trim($data->ordre))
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
     * Liste des utilisateurs ayant été assigner à au moins un ticket
     * @return User[] Returns an array of User objects
    */
    public function findUsersWithTicket($agency)
    {
        $query = $this->createQueryBuilder('u')
            ->join('u.tickets','t')
            ->Where('u.agency = :agency')
            ->setParameter('agency', $agency)
            ->setMaxResults(20)
            ->groupBy('u.id')
            ->having('COUNT(t.id) > :minTickets')
            ->setParameter(':minTickets', 0)
        ;
        return $query->getQuery()->getResult();
    }

    /**
     * Liste des admins des agences
     * @return User[] Returns an array of User objects
    */
    public function findAgenciesAdmins()
    {
        $query = $this->createQueryBuilder('u');

        $query = $query
            ->where('u.agency IS NOT NULL')
            ->andWhere('u.type = :type')
            ->setParameter('type', User::TYPE['ADMIN'])
        ;
        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return User[] Returns an array of User objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('u.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
