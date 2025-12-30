<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Agent;
use App\Entity\Client\Prospect;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Prospect>
 *
 * @method Prospect|null find($id, $lockMode = null, $lockVersion = null)
 * @method Prospect|null findOneBy(array $criteria, array $orderBy = null)
 * @method Prospect[]    findAll()
 * @method Prospect[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProspectRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Prospect::class);
    }

    /**
     * Filter les Prospects
     * @param object $data
     * @param Agency|null $agency
     * @return Prospect[]
     */
    public function findAttribution($agency, $user, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u');

        if(isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', $data->status)
            ;
        }
        if(isset($data->archiver) && TypeVariable::is_not_null($data->archiver) && $data->archiver){
            $query = $query
                ->andWhere('p.archiver = :archiver')
                ->setParameter('archiver', Prospect::ARCHIVER[$data->archiver])
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) &&$user){
            $query = $query
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        $query = $query->orderBy('p.createdAt', 'DESC');
        $query = $query->setMaxResults(100) ;

        return $query->getQuery()->getResult();
    }

        /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return Prospect[]
     */
    public function findRowBord($agency, $data, $type=null, $user=null, $subdivision=null, $promotion=null, $archives=null, $conclus=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u')
            ->leftJoin('p.reservations','re')
            ->leftJoin('re.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','i')
            ->leftJoin('i.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', $type)
            ;
        }
        if(isset($archives) && TypeVariable::is_not_null($archives) && $archives){
            $query = $query
                ->andWhere('p.archiver = :archiver')
                ->setParameter('archiver', Prospect::ARCHIVER[$archives])
            ;
        }
        if(isset($promotion) && TypeVariable::is_not_null($promotion) && $promotion){
            $query = $query
                ->andWhere('pro.id = :proId')
                ->setParameter('proId', $promotion->getId())
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('pro.id = :proUuid')
                ->setParameter('proUuid', $data->autre)
            ;
        }
        if(isset($subdivision) && TypeVariable::is_not_null($subdivision) && $subdivision){
            $query = $query
                ->andWhere('sub.id = :subId')
                ->setParameter('subId', $subdivision->getId())
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('sub.id = :subUuid')
                ->setParameter('subUuid', $data->bien)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('u.id = :userUuid')
                ->setParameter('userUuid', $user->getId())
            ;
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $data->libelle)
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $data->dateD)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $query = $query
                ->andWhere('p.createdAt <= :dateF')
                ->setParameter('dateF', $data->dateF)
            ;
        }
        return $query->getQuery()->getResult();
    }

          /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return int
     */
    public function findCountBord($agency, $data, $type=null, $user=null, $subdivision=null, $promotion=null, $archives=null, $conclus=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u')
            ->leftJoin('p.reservations','re')
            ->leftJoin('re.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','i')
            ->leftJoin('i.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', $type)
            ;
        }
        if(isset($archives) && TypeVariable::is_not_null($archives) && $archives){
            $query = $query
                ->andWhere('p.archiver = :archiver')
                ->setParameter('archiver', Prospect::ARCHIVER[$archives])
            ;
        }
        if(isset($promotion) && TypeVariable::is_not_null($promotion) && $promotion){
            $query = $query
                ->andWhere('pro.id = :proId')
                ->setParameter('proId', $promotion->getId())
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('pro.id = :proUuid')
                ->setParameter('proUuid', $data->autre)
            ;
        }
        if(isset($subdivision) && TypeVariable::is_not_null($subdivision) && $subdivision){
            $query = $query
                ->andWhere('sub.id = :subId')
                ->setParameter('subId', $subdivision->getId())
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('sub.id = :subUuid')
                ->setParameter('subUuid', $data->bien)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('u.id = :userUuid')
                ->setParameter('userUuid', $user->getId())
            ;
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $data->libelle)
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $data->dateD)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $query = $query
                ->andWhere('p.createdAt <= :dateF')
                ->setParameter('dateF', $data->dateF)
            ;
        }
        return count($query->getQuery()->getResult());
    }

    /**
     * Filter les Prospects
     * @param object $data
     * @param Agency|null $agency
     * @param string $type
     * @return Prospect[]
     */
    public function findFilter(object $data, $agency, $type, $user, $archiver = 'NON')
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u')
            ->leftJoin('p.reservations','re')
            ->leftJoin('re.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','i')
            ->leftJoin('i.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', $type)
            ;
        }
        if(isset($archiver) && TypeVariable::is_not_null($archiver) && $archiver){
            $query = $query
                ->andWhere('p.archiver = :archiver')
                ->setParameter('archiver', Prospect::ARCHIVER[$archiver])
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('p.id = :prosUuid')
                ->setParameter('prosUuid', $data->name)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('pro.id = :proUuid')
                ->setParameter('proUuid', $data->autre)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('sub.id = :subUuid')
                ->setParameter('subUuid', $data->bien)
            ;
        }
        if(isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle){
            $query = $query
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $data->libelle)
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('p.createdAt <= :dateF')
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

    /**
     * Recuperer les prospect en fonction d'un agent
     * @param Agency|null $agency
     * @param Agent|null $agent
     * @return Prospect[]
     */
    public function findAgent(?Agency $agency, Agent $agent, object $data, $user=null)
    {
        $query = $this->agency($agency);
        if(isset($agent) && TypeVariable::is_not_null($agent) && $agent){
            $query = $query
                ->join('p.attribuates', 'a')
                ->join('a.agent', 'ag')
                ->andWhere('ag.id = :uuid')
                ->setParameter('uuid', $agent->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL'){
        }else{
            $query = $query ->setMaxResults(10) ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return Prospect[]
     */
    public function findBoard($data, ?\DateTime $dateD, ?\DateTime $dateF, ?Agency $agency, ?string $status)
    {
        $query = $this->agency($agency);
        if(isset($status) && $status){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', Prospect::STATUS[$status])
            ;
        }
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
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Prospect $entity, bool $flush = true): void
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
    public function remove(Prospect $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Prospect[] Returns an array of Prospect objects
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
    public function findOneBySomeField($value): ?Prospect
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
