<?php

namespace App\Repository\Client;

use App\Entity\Client\QuoteOwner;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<QuoteOwner>
 *
 * @method QuoteOwner|null find($id, $lockMode = null, $lockVersion = null)
 * @method QuoteOwner|null findOneBy(array $criteria, array $orderBy = null)
 * @method QuoteOwner[]    findAll()
 * @method QuoteOwner[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class QuoteOwnerRepository extends ServiceEntityRepository
{
  

    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, QuoteOwner::class);
    }

        public function findList($data, $agency)
    {
        $query = $this->agency($agency);

        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {

            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('q.trustee', 'trustee')
                    ->andWhere("trustee IS NULL")
                    ->andWhere("q.isBon = :isBon")
                    ->setParameter('isBon',$data->isBon);
            }else{
                $query = $query
                    ->join('d.trustee', 'trustee')
                    ->andWhere("d.isBon = :isBon")
                    ->setParameter('isBon',$data->isBon);
            }
        }
        $query = $query
            ->setMaxResults(10)
            ->orderBy("q.id", "DESC")
        ;
        return $query->getQuery()->getResult();
    }

        /**
    * @return QuoteOwner[] Returns an array of QuoteOwner objects
    */
    public function findFilter($data, $construction, $agency, $isBon = false)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('q.isBon = :isBon')
            ->setParameter('isBon', $isBon);
        if($construction){
            $query = $query
                ->join('q.construction', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $construction->getId())
            ;
        }
        if(isset($data->provider) && TypeVariable::is_not_null($data->provider) && $data->provider){
            $query = $query
                ->join('q.provider', 'provider')
                ->andWhere('provider.id = :pid')
                ->setParameter('pid', $data->provider)
            ;
        }
        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic){
            $query = $query
                ->join('q.trustee', 'trustee')
                ->andWhere('trustee.id = :pid')
                ->setParameter('pid', $data->syndic)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('q.construction', 'c')
                ->andWhere('LOWER(c.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('q.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('q.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('q.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("q.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(d.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(d.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(d.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('q.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("q.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('q.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {
              if ($data->list == "LOCATIVE") {
                $query = $query
                ->leftJoin('q.trustee', 'trustee1')
                ->andWhere("trustee1 IS NULL")
                ->andWhere("q.isBon = false");
            }else{
                $query = $query
                    ->join('q.trustee', 'trustee1')
                    ->andWhere("d.isBon = false");
            }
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
        return $query = $this->createQueryBuilder('q')
            ->andWhere('q.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(QuoteOwner $entity, bool $flush = true): void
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
    public function remove(QuoteOwner $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return QuoteOwner[] Returns an array of QuoteOwner objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('q.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?QuoteOwner
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
