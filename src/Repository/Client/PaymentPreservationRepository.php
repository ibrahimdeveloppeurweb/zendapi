<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\PaymentPreservation;
use App\Entity\Client\Prospect;
use App\Entity\Client\Treasury;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PaymentPreservation>
 *
 * @method PaymentPreservation|null find($id, $lockMode = null, $lockVersion = null)
 * @method PaymentPreservation|null findOneBy(array $criteria, array $orderBy = null)
 * @method PaymentPreservation[]    findAll()
 * @method PaymentPreservation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PaymentPreservationRepository extends ServiceEntityRepository
{
   /** @var TypeVariable $type */
   private $type;
   public function __construct(ManagerRegistry $registry, TypeVariable $type)
   {
       $this->type = $type;
       parent::__construct($registry, PaymentPreservation::class);
   }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(PaymentPreservation $entity, bool $flush = true): void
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
    public function remove(PaymentPreservation $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }
    
    /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return PaymentPreservation[]
     */
    public function findBoard($data, ?\DateTime $dateD, ?\DateTime $dateF, ?Agency $agency)
    {
        $query = $this->agency($agency);
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('p.date <= :dateF')
                ->setParameter('dateF', $dateF)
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

      /**
     * Recuperer un paiement si il vous est attribuer
     * @param User|null $user
     * @param Prospect|null $prospect
     * @param Agency|null $agency
     * @return PaymentPreservation[]
     */
    public function findByAttribution(?User $user, $data, $agency, ?Prospect $prospect = null)
    {
        $query = $this->agency($agency);

        if(isset($prospect) && TypeVariable::is_not_null($prospect) && $prospect){
            $query = $query
                ->leftJoin('p.invoicePreservation', 'i')
                ->leftJoin('i.prospect', 'p')
                ->andWhere('p.id = :uuid')
                ->setParameter('uuid', $prospect->getId())
            ;
        }       
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
            $query = $query->setMaxResults(30)  ;
        }

        return $query->getQuery()->getResult();
    }

    
    /**
    * @return PaymentPreservation[] Returns an array of PaymentCustomer objects
    */
    public function findFilter($data, $prospect, ?Treasury $treasury, $agency)
    {
        $query = $this->agency($agency);

        if(isset($prospect) && $prospect){
            $query = $query
                ->join('p.invoicePreservation', 'i')
                ->leftJoin('i.prospect', 'p')                                
                ->andWhere('p.id = :uuid')
                ->setParameter('uuid', $prospect)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('p.invoicePreservation', 'i')
                ->join('i.folder', 'f')
                ->andWhere('LOWER(f.code) LIKE :Fcode')
                ->setParameter('Fcode', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('p.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($treasury) && $treasury ){
            $query = $query
                ->join('p.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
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
                ->orderBy('p.date', $this->type->trim($data->ordre))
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
    //  * @return PaymentPreservation[] Returns an array of PaymentPreservation objects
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
    public function findOneBySomeField($value): ?PaymentPreservation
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
