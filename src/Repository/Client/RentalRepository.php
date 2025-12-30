<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\BlockHouse;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Rental;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Rental|null find($id, $lockMode = null, $lockVersion = null)
 * @method Rental|null findOneBy(array $criteria, array $orderBy = null)
 * @method Rental[]    findAll()
 * @method Rental[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RentalRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Rental::class);
    }

    /**
     * Trouve toutes les locations associées à un bloc spécifique pour une agence donnée
     * 
     * @param BlockHouse $block Le bloc de maison
     * @param Agency $agency L'agence
     * @return Rental[] Retourne un tableau de locations
     */
    public function findWithBlock(BlockHouse $block, Agency $agency): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.blockHouse', 'b')
            ->andWhere('r.id = :blockId')
            ->andWhere('r.agency = :agency')
            ->setParameter('blockId', $block->getId())
            ->setParameter('agency', $agency)
            ->orderBy('r.porte', 'ASC') // Trier par numéro de porte
            ->addOrderBy('r.type', 'ASC') // Puis par type
            ->getQuery()
            ->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return Rental[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('r.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }
    /**
     * @param Agency|null $agency
     * @return Rental[]
     */
    public function findBySyndic($agency, $syndic)
    {
        $query = $this->agency($agency);
        if(isset($syndic) && TypeVariable::is_not_null($syndic) && $syndic){
            $query = $query
                ->leftJoin('r.tantiemes', 't')
                ->join('t.trustee', 'tr')
                ->andWhere('tr.id = :uuid')
                ->setParameter('uuid', $syndic->getId())
            ;
        }
        $query = $query->orderBy('r.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer les locatives si il vous sont attribuer
     * @param User|null $user
     * @param Owner|null $owner
     * @param House|null $house
     * @param Agency|null $agency
     * @return Rental[]
     */
    public function findByAttribution(?User $user, $agency, $owner=null, $house=null, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->andWhere('h.id = :uuidH')
                ->setParameter('uuidH', $house->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('h.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('r.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    public function findRecouvrement(object $data, ?Owner $owner, ?House $house, ?Agency $agency)
    {
        $query = $this->agency($agency);
        //Par proprietaire
        if(isset($owner) && $owner){
            $query = $query
                ->leftJoin('r.house', 'h')
                ->leftJoin('h.owner', 'o')
                ->andWhere('o.id = :owner')
                ->setParameter('owner', $owner->getId())
            ;
        }
        //Par bien
        if(isset($house) && $house){
            $query = $query
                ->leftJoin('r.house', 'ho')
                ->andWhere('ho.id = :house')
                ->setParameter('house', $house->getId())
            ;
        }
        return $query->getQuery()->getResult();
    }

        /**
     * Compter le nombre locative en fonction de la requete
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @param string|null $proprietaire
     * @return int
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data, $owner=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.house', 'h')
            ->leftJoin('r.contracts', 'c')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('h.owner', 'o')
        ;

        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('c.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateDeb) && TypeVariable::is_not_null($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * Compter le nombre locative en fonction de la requete
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @param string|null $proprietaire
     * @return int
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data, $owner=null)
    {
        $query = $this->agency($agency)->select('COUNT(r.uuid)');
        $query = $query
            ->leftJoin('r.house', 'h')
            ->leftJoin('r.contracts', 'c')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('h.owner', 'o')
        ;

        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('c.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateDeb) && TypeVariable::is_not_null($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
     * Recupere la date en fonction des parametres
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $proprietaire
     * @return Rental[]
     */
    public function findBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, $data, $owner=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.house', 'h')
            ->leftJoin('r.contracts', 'c')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('h.owner', 'o')
        ;

        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('c.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateDeb) && TypeVariable::is_not_null($dateDeb) && $dateDeb){
            $query = $query
            ->andWhere('r.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
            ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * Filtre des locatives
     * @param object $data
     * @param Owner|null $owner
     * @param User|null $user
     * @param Agency|null $agency
     * @return Rental[]
     */
    public function findFilter(object $data, ?Owner $owner, ?Agency $agency, ?User $user=null)
    {
        $query = $this->agency($agency);
        if($owner){
            $query = $query
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('r.house', 'HO')
                ->join('HO.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('r.house', 'ho')
                ->join('ho.owner', 'ow')
                ->andWhere('LOWER(ow.nom) LIKE :Onom')
                ->setParameter('Onom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('r.house', 'Ho')
                ->andWhere('LOWER(Ho.nom) LIKE :Hnom')
                ->setParameter('Hnom', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('r.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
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
                ->orderBy('r.porte', $this->type->trim($data->ordre))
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
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('r')
                ->andWhere('r.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('r');
    }

    // /**
    //  * @return Rental[] Returns an array of Rental objects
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
    public function findOneBySomeField($value): ?Rental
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