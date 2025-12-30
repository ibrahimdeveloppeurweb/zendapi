<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Rental;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method House|null find($id, $lockMode = null, $lockVersion = null)
 * @method House|null findOneBy(array $criteria, array $orderBy = null)
 * @method House[]    findAll()
 * @method House[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class HouseRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, House::class);
    }
    /**
     * @param Agency|null $agency
     * @return House[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('h.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer les biens si il vous sont attribuer
     * @param Agency|null $agency
     * @return House[]
     */
    public function findBySyndic($agency, $syndic)
    {
        $query = $this->agency($agency);
        if(isset($syndic) && TypeVariable::is_not_null($syndic) && $syndic){
            $query = $query
                ->leftJoin('h.tantiemes', 't')
                ->join('t.trustee', 'tr')
                ->andWhere('tr.id = :uuid')
                ->andWhere('t.rental is null')
                ->setParameter('uuid', $syndic->getId())
            ;
        }
        $query = $query->orderBy('h.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer les biens si il vous sont attribuer
     * @param User|null $user
     * @param Owner|null $owner
     * @param Agency|null $agency
     * @return House[]
     */
    public function findByAttribution(?User $user, $agency, $owner, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('h.resilie = :resilie')
            ->setParameter('resilie', false)
        ;
        if(isset($owner) && TypeVariable::is_not_null($owner) && $owner){
            $query = $query
                ->join('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId())
            ;
        }
        // if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
        //     $query = $query
        //         ->andWhere('h.etat = :etat')
        //         ->setParameter('etat', House::ETAT[$data->etat])
        //     ;
        // }
        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type){
            $query = $query
                ->andWhere('h.disponible = :type')
                ->setParameter('type', House::DISPONIBLE[$data->type])
            ;
        }
        if (isset($data->mandat) && TypeVariable::is_not_null($data->mandat) && $data->mandat === 'MANDAT') {
            $query = $query
                ->andWhere('h.mandat IS NULL')
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('h.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('h.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer un bien a partir d'un partie de son nom
     * @param string|null $nom
     * @param Agency|null $agency
     * @return House|null
     */
    public function findLikeNom(?string $nom, ?Agency $agency): ?House
    {
        $query = $this->agency($agency);
        if(isset($nom) && TypeVariable::is_not_null($nom) && $nom){
            $query = $query
                ->andWhere('LOWER(h.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($nom).'%')
                ->orderBy('h.nom', 'ASC')
                ->setMaxResults(1)
            ;
        }
        return (isset($nom) && TypeVariable::is_not_null($nom)) ? $query->getQuery()->getOneOrNullResult() : null;
    }
    
    /**
     * @param object $data
     * @param Agency $agency
     * @return House[]
     */
    public function findReport(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->andWhere('LOWER(h.nom) LIKE :nom')
                ->setParameter('nom', '%' . $this->type->trim($data->name) . '%');
        }
        if (isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien) {
            $query = $query
                ->leftJoin('h.owner', 'ow')
                ->andWhere('LOWER(ow.nom) LIKE :Onom')
                ->setParameter('Onom', '%' . $this->type->trim($data->bien) . '%');
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateD);
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateF);
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            $query = $query
                ->andWhere('LOWER(h.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat));
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("h.createdAt = :create")
                ->setParameter('create', $create);
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('h.nom', $this->type->trim($data->ordre));
        }
        if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0) {
            $query = $query
                ->setMaxResults($data->count);
        }

        return $query->getQuery()->getResult();
    }


    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $disponible
     * @param string|null $etat
     * @param string|null $proprietaire
     * @return integer
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $disponible, ?string $etat, $data, $owner=null)
    {
        $query = $this->agency($agency);
        $query = $query->leftJoin('h.owner', 'o');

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
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        if (isset($disponible) && TypeVariable::is_not_null($disponible)) {
            $query = $query
                ->andWhere('h.disponible = :disponible')
                ->setParameter('disponible', House::DISPONIBLE[$disponible]);
        }
        if (isset($etat) && TypeVariable::is_not_null($etat) && $etat) {
            $query = $query
                ->andWhere('h.etat = :etat')
                ->setParameter('etat', House::ETAT[$etat]);
        }
        return $query->getQuery()->getResult();
    }


    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $disponible
     * @param string|null $etat
     * @param string|null $proprietaire
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $disponible, ?string $etat, $data, $owner=null): int
    {
        $query = $this->agency($agency)->select('COUNT(h.uuid)');
        $query = $query->leftJoin('h.owner', 'o');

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
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        if (isset($disponible) && TypeVariable::is_not_null($disponible)) {
            $query = $query
                ->andWhere('h.disponible = :disponible')
                ->setParameter('disponible', House::DISPONIBLE[$disponible]);
        }
        if (isset($etat) && TypeVariable::is_not_null($etat) && $etat) {
            $query = $query
                ->andWhere('h.etat = :etat')
                ->setParameter('etat', House::ETAT[$etat]);
        }
        return (int)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * @param object $data
     * @param User|null $user
     * @param Owner|null $owner
     * @param Agency $agency
     * @return House[]
     */
    public function findFilter(object $data, ?Owner $owner, Agency $agency, ?User $user=null)
    {
        $query = $this->agency($agency);
        if ($owner) {
            $query = $query
                ->leftJoin('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $owner->getId());
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('h.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->leftJoin('h.owner', 'ow')
                ->andWhere('LOWER(ow.nom) LIKE :Onom')
                ->setParameter('Onom', '%' . $this->type->trim($data->name) . '%');
        }
        if (isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien) {
            $query = $query
                ->andWhere('LOWER(h.nom) LIKE :nom')
                ->setParameter('nom', '%' . $this->type->trim($data->bien) . '%');
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('h.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateD);
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateF);
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("h.createdAt = :create")
                ->setParameter('create', $create);
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(h.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%');
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            $query = $query
                ->andWhere('LOWER(h.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat));
        }
        if (isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie) {
            $query = $query
                ->andWhere('LOWER(h.disponible) = :disponible')
                ->setParameter('disponible', $this->type->trim($data->categorie));
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('h.nom', $this->type->trim($data->ordre));
        }
        if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0) {
            $query = $query
                ->setMaxResults($data->count);
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency $agency
     * @param Owner $owner
     * @param User|null $user
     * @param string $disponible
     * @param string $etat
     * @return House[]
     */
    public function withRental(Agency $agency, Owner $owner, string $disponible, string $etat, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query
            ->join('h.rentals', 'r')
            ->andWhere('h.owner = :owner')
            ->setParameter('owner', $owner)
            ->andWhere('h.disponible = :disponible')
            ->setParameter('disponible', House::DISPONIBLE[$disponible])
            ->andWhere('r.etat = :etat')
            ->setParameter('etat', Rental::ETAT[$etat])
            ->andWhere('h.mandate IS NOT NULL')
            ->orderBy('h.id', 'ASC');
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('h.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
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
            return $this->createQueryBuilder('h')
                ->andWhere('h.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('h');
    }
}
