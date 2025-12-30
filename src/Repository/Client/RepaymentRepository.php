<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Repayment;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Repayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method Repayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method Repayment[]    findAll()
 * @method Repayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RepaymentRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Repayment::class);
    }

    /**
     * @return Repayment[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.validateurs', 'v')
            ->andWhere('r.etat = :etat')
            ->setParameter('etat', Repayment::ETAT['INVALIDE'])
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
     * Recuperer les reversemenets de bien si il vous sont attribuer
     * @param User|null $user
     * @param Owner|null $owner
     * @param House|null $house
     * @param Agency|null $agency
     * @return Repayment[]
     */
    public function findByAttribution(?User $user, $agency, $owner=null,  $house=null, $data)
    {
        $query = $this->agency($agency);
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->join('r.house', 'H')
                ->andWhere('H.id = :house')
                ->setParameter('house', $house->getId())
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
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', Repayment::ETAT[$data->etat])
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('r.createdAt', 'DESC') ;;

        return $query->getQuery()->getResult();
    }


        /**
    * @return integer Returns an number of Repayment objects
    */
    public function findRowBoard($dateDeb, $dateFin, $agency, $etat, $data, $owner=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if (isset($owner) && TypeVariable::is_not_null($owner)) {
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId());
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
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
    * @return integer Returns an number of Repayment objects
    */
    public function findCountBoard($dateDeb, $dateFin, $agency, $etat, $data, $owner=null)
    {
        $query = $this->agency($agency)->select('COUNT(r.uuid)');
        $query = $query
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if (isset($owner) && TypeVariable::is_not_null($owner)) {
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId());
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
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Repayment[] Returns an array of Repayment objects
    */
    public function findByOwner($folder, $agency)
    {
        $query = $this->agency($agency);
        if(isset($folder) &&  $folder){
            $query = $query
                ->leftJoin('r.owner', 'o')
                ->Join('o.houses', 'h')
                ->Join('h.optionHouses', 'oh')
                ->Join('oh.folder', 'f')
                ->andWhere("f.id = :uuid")
                ->setParameter('uuid', $folder->getId())
            ;
        }
        
        return $query->getQuery()->getResult();
    }

    /**
    * @return Repayment[] Returns an array of Repayment objects
    */
    public function findReport($data, $agency, $etat)
    {
        $query = $this->agency($agency);
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->leftJoin('r.folder', 'fo')
                ->andWhere('LOWER(fo.code) LIKE :Fcode')
                ->setParameter('Fcode', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->leftJoin('r.house', 'ho')
                ->andWhere('LOWER(ho.nom) LIKE :nomH')
                ->setParameter('nomH', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->leftJoin('r.owner', 'own')
                ->andWhere('LOWER(own.nom) LIKE :nomO')
                ->setParameter('nomO', '%'.$this->type->trim($data->autre).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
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
        if ($etat) {               
            $query = $query
                ->andWhere('LOWER(r.etat) = :etat')
                ->setParameter('etat', Repayment::ETAT['VALIDE'])
            ;
        } else {
            if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
                $query = $query
                    ->andWhere('LOWER(r.etat) = :etat')
                    ->setParameter('etat', $this->type->trim($data->etat))
                ;
            }
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('r.createdAt', $this->type->trim($data->ordre))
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
    * @return Repayment[] Returns an array of Repayment objects
    */
    public function findFilter($data, $owner, $agency, $user = null)
    {
        $query = $this->agency($agency);

        if($owner){
            $query = $query
                ->leftJoin('r.house', 'h')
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
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('LOWER(o.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('r.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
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
                ->andWhere('LOWER(r.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(r.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('r.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("r.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('r.createdAt', $this->type->trim($data->ordre))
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
    //  * @return Repayment[] Returns an array of Repayment objects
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
    public function findOneBySomeField($value): ?Repayment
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