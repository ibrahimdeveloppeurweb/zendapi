<?php

namespace App\Repository\Provider;

use App\Entity\Admin\Agency;
use App\Entity\Client\Treasury;
use Doctrine\ORM\ORMException;
use App\Entity\Provider\InvoicePayment;
use App\Utils\TypeVariable;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<InvoicePayment>
 *
 * @method InvoicePayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoicePayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoicePayment[]    findAll()
 * @method InvoicePayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoicePaymentRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, InvoicePayment::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(InvoicePayment $entity, bool $flush = true): void
    {
        $this->_em->persist($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function remove(InvoicePayment $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
    * @return InvoicePayment[] Returns an array of InvoicePayment objects
    */
    public function findFilter($data, $treasury, $agency)
    {
        $query = $this->agency($agency);
        
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('i.treasury','t')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('i.treasury','t')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('i.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $this->type->trim($data->max))
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $this->type->trim($data->max))
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($data->create);
            $query = $query
                ->andWhere("i.createdAt = :create")
                ->setParameter('create', $this->type->trim($data->max))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('i.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("i.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(i.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('i.date', $this->type->trim($data->ordre))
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
    * @return float Returns an number of InvoicePayment objects
    */
    public function findBoardTreasury($dateDeb, $dateFin, $treasury, $agency, $operation)
    {
        if ($operation === 'SUM') {
            $query = $this->agency($agency)->select('SUM(i.montant) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(i.uuid)');
        }
        if(isset($treasury) && $treasury ){
            $query = $query
                ->join('i.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query
            ->andWhere('i.etat = :etat')
            ->setParameter('etat', InvoicePayment::ETAT['VALIDE'])
            // ->andWhere('p.status = :status')
            // ->setParameter('status', InvoicePayment::STATUS['CONFIRMER'])
        ;

        return (float)$query->getQuery()->getSingleScalarResult();
    }


    /**
    * @return float Returns an number of InvoicePayment objects
    */
    public function findBySumWithoutDay($agency, $treasury)
    {
        $query = $this->agency($agency)->select('SUM(i.montant) as montant');
        $query = $query
            ->andWhere('i.treasury = :treasury')
            ->setParameter('treasury', $treasury)
        ;
        return (float)$query->getQuery()->getSingleScalarResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return InvoicePayement[] Returns an array of InvoicePayement objects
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
    public function findOneBySomeField($value): ?InvoicePayement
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
