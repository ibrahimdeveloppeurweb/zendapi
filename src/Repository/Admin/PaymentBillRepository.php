<?php

namespace App\Repository\Admin;

use App\Utils\TypeVariable;
use App\Entity\Admin\PaymentBill;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method PaymentBill|null find($id, $lockMode = null, $lockVersion = null)
 * @method PaymentBill|null findOneBy(array $criteria, array $orderBy = null)
 * @method PaymentBill[]    findAll()
 * @method PaymentBill[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PaymentBillRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, PaymentBill::class);
        $this->type = $type;
    }

    /**
    * @return PaymentBill[] Returns an array of PaymentBill objects
    */
    public function findByDate($dateDeb, $dateFin, $etat, $status)
    {
        $query = $this->createQueryBuilder('p');
        if(isset($etat) && $etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        if(isset($status) && $status){
            $query = $query
                ->andWhere('p.status <> :status')
                ->setParameter('status', $this->type->trim($status))
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $this->type->trim($dateDeb))
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
            ->andWhere('p.date <= :dateF')
            ->setParameter('dateF', $this->type->trim($dateFin))
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
    * @return PaymentBill[] Returns an array of PaymentBill objects
    */
    public function findByAgency($agency)
    {
        $query = $this->createQueryBuilder('p');
        $query
            ->join('p.bill', 'b')
            ->join('b.agency', 'a')
            ->andWhere('a.id = :uuid')
            ->setParameter('uuid', $agency->getId())
        ;

        return $query->getQuery()->getResult();
    }

    /**
    * @return PaymentBill[] Returns an array of PaymentBill objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->createQueryBuilder('p');

        if(isset($agency) && $agency){
            $query = $query
                ->join('p.bill', 'b')
                ->join('b.agency', 'a')
                ->andWhere('a.id = :uuid')
                ->setParameter('uuid', $agency)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('p.bill', 'bi')
                ->join('bi.agency', 'a')
                ->andWhere('LOWER(a.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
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
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->join('p.bill', 'bi')
                ->andWhere('LOWER(bi.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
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
                ->orderBy('p.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return PaymentBill[] Returns an array of PaymentBill objects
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
    public function findOneBySomeField($value): ?PaymentBill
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
