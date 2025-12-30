<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Entity\Client\RenewMandate;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method RenewMandate|null find($id, $lockMode = null, $lockVersion = null)
 * @method RenewMandate|null findOneBy(array $criteria, array $orderBy = null)
 * @method RenewMandate[]    findAll()
 * @method RenewMandate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RenewMandateRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, RenewMandate::class);
    }
    /**
     * Recuperer les renouvellement de mandat si il vous sont attribuer
     * @param User|null $user
     * @param Owner|null $owner
     * @param House|null $house
     * @param Agency|null $agency
     * @return RenewMandate[]
     */
    public function findByAttribution(?User $user, $agency, $owner=null,  $house=null, $data)
    {
        $query = $this->agency($agency);
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->join('r.mandate', 'm')
                ->join('m.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->join('r.mandate', 'M')
                ->join('M.house', 'H')
                ->andWhere('H.id = :house')
                ->setParameter('house', $house->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.mandate', 'ma')
                ->join('ma.house', 'ho')
                ->join('ho.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', RenewMandate::ETAT[$data->etat])
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('r.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }


    /**
    * @return RenewMandate[] Returns an array of RenewMandate objects
    */
    public function findFilter($data, $owner, $agency, $user=null)
    {
        $query = $this->agency($agency);

        if(isset($tenant) && $tenant){
            $query = $query
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.mandate', 'ma')
                ->join('ma.house', 'ho')
                ->join('ho.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('r.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('r.mandate', 'm')
                ->andWhere('LOWER(m.code) LIKE :Mcode')
                ->setParameter('Mcode', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('r.dateD >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('r.dateF <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("r.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(r.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('r.montantCom >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("r.montantCom <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('r.date', $this->type->trim($data->ordre))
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
        return $query = $this->createQueryBuilder('r')
            ->andWhere('r.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return RenewMandate[] Returns an array of RenewMandate objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('r.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?RenewMandate
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}