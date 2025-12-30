<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Owner;
use App\Entity\Client\TerminateMandate;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TerminateMandate>
 *
 * @method TerminateMandate|null find($id, $lockMode = null, $lockVersion = null)
 * @method TerminateMandate|null findOneBy(array $criteria, array $orderBy = null)
 * @method TerminateMandate[]    findAll()
 * @method TerminateMandate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TerminateMandateRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, TerminateMandate::class);
    }

    /**
     * Recuperer les resiliation de mandat de bien si il vous sont attribuer
     * @param User|null $user
     * @param Owner|null $owner
     * @param House|null $house
     * @param Agency|null $agency
     * @return TerminateMandate[]
     */
    public function findByAttribution(?User $user, $agency, $owner=null,  $house=null, $data)
    {
        $query = $this->agency($agency);
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->join('t.mandate', 'm')
                ->join('m.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->join('t.mandate', 'ma')
                ->join('ma.house', 'ho')
                ->andWhere('ho.id = :house')
                ->setParameter('house', $house->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('t.mandate', 'man')
                ->join('man.house', 'H')
                ->join('H.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('t.etat = :etat')
                ->setParameter('etat', TerminateMandate::ETAT[$data->etat])
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('t.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }


    /**
    * @return TerminateMandate[] Returns an array of TerminateMandate objects
    */
    public function findFilter(object $data, ?Owner $owner, Agency $agency, User $user = null)
    {
        $query = $this->agency($agency);
        if(isset($owner) && $owner){
            $query = $query
                ->join('t.mandate', 'm')
                ->join('m.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('t.mandate', 'man')
                ->join('man.house', 'H')
                ->join('H.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('t.mandate', 'm')
                ->join('m.owner', 'o')
                ->andWhere('LOWER(o.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('t.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('t.contract', 'c')
                ->andWhere('LOWER(c.code) LIKE :Ccode')
                ->setParameter('Ccode', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('t.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('t.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("t.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(t.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('t.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('t.id', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        
        return $query->getQuery()->getResult();
    }

    public function agency(Agency $agency)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(TerminateMandate $entity, bool $flush = true): void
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
    public function remove(TerminateMandate $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return TerminateMandate[] Returns an array of TerminateMandate objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('t.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?TerminateMandate
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
