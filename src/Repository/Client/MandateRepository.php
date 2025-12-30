<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Mandate;
use App\Entity\Client\Owner;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Mandate|null find($id, $lockMode = null, $lockVersion = null)
 * @method Mandate|null findOneBy(array $criteria, array $orderBy = null)
 * @method Mandate[]    findAll()
 * @method Mandate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MandateRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Mandate::class);
        $this->type = $type;
    }
    /**
     * @param Agency|null $agency
     * @return Mandate[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('m.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('m.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('m.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * @return Mandate[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('m.house', 'h')
            ->leftJoin('h.validateurs', 'v')
            ->andWhere('m.etat = :etat')
            ->setParameter('etat', Mandate::ETAT['INVALIDE'])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->andWhere('v.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer les mandat si il vous sont attribuer
     * @param User|null $user
     * @param Owner|null $owner
     * @param Agency|null $agency
     * @return Mandate[]
     */
    public function findByAttribution(?User $user, $agency, $owner, $data)
    {
        $query = $this->agency($agency);
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->join('m.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('m.house', 'H')
                ->join('H.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('m.etat = :etat')
                ->setParameter('etat', $data->etat)
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('m.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }


    /**
    * @return Mandate[] Returns an array of Mandate objects
    */
    public function findByEtat($agency, $etat, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('m.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('m.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        $query = $query->setMaxResults(10); 
        return $query->getQuery()->getResult();
    }

    /**
    * @return Mandate[] Returns an array of Mandate objects
    */
    public function findByOwner($agency, $owner)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('m.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('o.id = :uuid')
            ->setParameter('uuid', $owner->getId())
        ;
        return $query->getQuery()->getResult();
    }

        /**
    * @return integer Returns an number of Mandate objects
    */
    public function findRowBoard($dateDeb, $dateFin, $agency, $etat, $data = null, $owner = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('m.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if(isset($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('m.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('m.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('m.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
    * @return integer Returns an number of Mandate objects
    */
    public function findCountBoard($dateDeb, $dateFin, $agency, $etat, $data = null, $owner = null)
    {
        $query = $this->agency($agency)->select('COUNT(m.uuid)');
        $query = $query
            ->leftJoin('m.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if(isset($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('m.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('m.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('m.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Mandate[] Returns an array of Mandate objects
    */
    public function findFilter($data, $owner, $agency, $user = null)
    {
        $query = $this->agency($agency);

        if($owner){
            $query = $query
                ->leftJoin('m.house', 'h')
                ->leftJoin('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.house', 'H')
                ->join('H.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->leftJoin('m.house', 'ho')
                ->andWhere('LOWER(ho.nom) LIKE :Hnom')
                ->setParameter('Hnom', '%'.$this->type->trim($data->max).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('m.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->leftJoin('m.house', 'Ho')
                ->join('Ho.owner', 'ow')
                ->andWhere('LOWER(ow.nom) LIKE :Onom')
                ->setParameter('Onom', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('m.dateD >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('m.dateF <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("m.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(m.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(m.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(m.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('m.valeur >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("m.valeur <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('m.date', $this->type->trim($data->ordre))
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
        return $this->createQueryBuilder('m')
            ->andWhere('m.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return Mandate[] Returns an array of Mandate objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('h.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Mandate
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}