<?php

namespace App\Repository\Admin;

use App\Entity\Admin\Bill;
use App\Entity\Admin\Subscription;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Bill|null find($id, $lockMode = null, $lockVersion = null)
 * @method Bill|null findOneBy(array $criteria, array $orderBy = null)
 * @method Bill[]    findAll()
 * @method Bill[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BillRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Bill::class);
        $this->type = $type;
    }

    /**
    * @return float Returns an number of Bill objects
    */
    public function findTotalBoardDefault($dateDeb, $dateFin, $etat)
    {
        $query = $this->createQueryBuilder('b')->select('SUM(b.montant) as montant');
        if(isset($dateDeb) && $dateDeb){
            $dateD = new \DateTime($this->type->trim($dateDeb));
            $query = $query
                ->andWhere('b.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $dateF = new \DateTime($this->type->trim($dateFin));
            $query = $query
                ->andWhere('b.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->join('b.payments', 'p')
                ->andWhere('LOWER(p.etat) = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Bill[] Returns an array of Bill objects
    */
    public function findArrayBoard($dateDeb, $dateFin, $agency)
    {
        $query = $this->createQueryBuilder('b');
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('b.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('b.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($agency) && $agency){
            $query = $query
                ->join('b.agency', 'a')
                ->andWhere('a.id = :uuid')
                ->setParameter('uuid', $agency)
            ;
        }
        $query = $query ->orderBy('b.createdAt', 'DESC');
        return $query->getQuery()->setMaxResults(5)->getResult();
    }

    /**
    * @return Bill[] Returns an array of Bill objects
    */
    public function findByAgency($agency, $type, $etat)
    {
        $query = $this->createQueryBuilder('b');
        $query = $query
            ->join('b.agency', 'a')
            ->join('b.subscription', 's')
            ->andWhere('a.id = :uuid')
            ->setParameter('uuid', $agency->getId())
            ->andWhere('s.etat = :etats')
            ->setParameter('etats', Subscription::ETAT['VALIDE'])
            ->andWhere('b.type = :type')
            ->setParameter('type', $type)
            ->andWhere('b.etat <> :etat')
            ->setParameter('etat', $etat)
        ;

        return $query->getQuery()->getResult();
    }

   
    /**
    * @return Bill[] Returns an array of Bill objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->finderFilterAll($data, $agency);

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('b.agency', 'a')
                ->andWhere('LOWER(a.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime( $this->type->trim($data->create));
            $query = $query
                ->andWhere("b.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('b.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("b.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
      
        return $query->getQuery()->getResult();
    }
     /**
    * @return Bill[] Returns an array of Bill objects
    */
     public function finderFilterBill($data, $agency){

        $query = $this->finderFilterAll($data, $agency);

        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type){
            if($data->type !== 'TOUT'){
                $query = $query
                    ->andWhere('b.type = :type')
                    ->setParameter('type', $data->type)
                ;
            }
        }
        if(isset($data->formule) && TypeVariable::is_not_null($data->formule) && $data->formule){
            if($data->formule !== 'TOUT'){
                $query = $query
                    ->join('b.subscription', 's')
                    ->join('s.package', 'p')
                    ->andWhere('p.libelle = :formule')
                    ->setParameter('formule', $data->formule)
                ;
            }
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->join('b.subscription', 'su')
                ->andWhere('LOWER(su.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$data->libelle.'%')
            ;
        }
      
        return $query->getQuery()->getResult();
     }

     public function finderFilterAll($data, $agency){

        $query = $this->createQueryBuilder('b');

        if(isset($agency) && $agency){
            $query = $query
                ->join('b.agency', 'a')
                ->andWhere('a.id = :uuid')
                ->setParameter('uuid', $agency)
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('b.etat = :etat')
                ->setParameter('etat', $data->etat)
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime( $data->dateD);
            $query = $query
                ->andWhere('b.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime( $this->type->trim($data->dateF));
            $query = $query
                ->andWhere('b.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('b.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query;

     }

    // /**
    //  * @return FactureAgence[] Returns an array of FactureAgence objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('b.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?FactureAgence
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
