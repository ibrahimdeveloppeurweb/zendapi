<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Contract;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Contract|null find($id, $lockMode = null, $lockVersion = null)
 * @method Contract|null findOneBy(array $criteria, array $orderBy = null)
 * @method Contract[]    findAll()
 * @method Contract[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContractRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Contract::class);
        $this->type = $type;
    }
    /**
     * @param Agency|null $agency
     * @return Contract[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('c.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * @return Contract[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.validateurs', 'v')
            ->leftJoin('h.attribuates', 'at')
            ->leftJoin('at.user', 'u')
            ->andWhere('c.etat = :etat')
            ->setParameter('etat', Contract::ETAT['INACTIF'])
        ;
        if (!$user->getIsFirst()) {
            if(isset($user) && TypeVariable::is_not_null($user) && $user){
                $query = $query
                    ->andWhere('v.id = :uuid OR u.id = :uuid')
                    ->setParameter('uuid', $user->getId())
                ;
            }
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer un contrat si il vous est attribuer
     * @param User|null $user
     * @param owner|null $user
     * @param Agency|null $agency
     * @return Contract[]
     */
    public function findByAttribution(?User $user, $data, $agency, $tenant = null)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->leftJoin('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant->getId())
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $data->etat)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('c.rental', 'r')
                ->leftJoin('r.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('c.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Rapport des contrats
     * @param object $data
     * @param Agency $agency
     * @return Contract[]
     */
    public function findReport(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('c.tenant', 't')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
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
        };
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('c.dateEntr >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('c.dateFin <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("c.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(c.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('c.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("c.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('c.createdAt', $this->type->trim($data->ordre))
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
     * Rapport des contrats
     * @param object $data
     * @param Agency $agency
     * @return Contract[]
     */
    public function findReportTerme(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('c.tenant', 't')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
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
        };
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('c.dateFin >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('c.dateFin <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("c.dateFin = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(c.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('c.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("c.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('c.createdAt', $this->type->trim($data->ordre))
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
     * Recuperer les contrats en fonction de l'etat et du locataire
     * @param Agency $agency
     * @param string|null $etat
     * @param string|null $locataire
     * @return Contract[]
     */
    public function findByEtat(?Agency $agency, ?string $etat, $data = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('c.tenant', 't')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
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
        };
        if(isset($etat) && TypeVariable::is_not_null($etat)){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        $query = $query->setMaxResults(10); 
        return $query->getQuery()->getResult();
    }

    /**
     * Recupere les contrats en de la date debut et fin
     * @param Agency $agency
     * @param \DateTime $start
     * @param \DateTime $end
     * @return Contract[]
     */
    public function findByAgency(Agency $agency, \DateTime $start, \DateTime $end)
    {
        return $this->createQueryBuilder('c')
            ->join('c.agency','a')
            ->andWhere('a.id = :uuid')
            ->setParameter('uuid', $agency->getId())
            ->andWhere('a.etat = :etat')
            ->setParameter('etat', Agency::ETAT['ACTIF'])
            ->andWhere('c.etat = :etat')
            ->setParameter('etat', Contract::ETAT['ACTIF'])
            ->andWhere('c.createdAt >= :debut')
            ->setParameter('debut', $start)
            ->andWhere('c.createdAt <= :fin')
            ->setParameter('fin', $end)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Recupere les contracts actif par agence
     * @param Agency|null $agency
     * @return Contract[]
     */
    public function findByAgencyActif(?Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($agency) && $agency && $agency !== null) {
            $query
                ->join('c.agency','a')
                ->andWhere('a.id = :uuid')
                ->setParameter('uuid', $agency->getId())
                ->andWhere('a.etat = :etat')
                ->setParameter('etat', Agency::ETAT['ACTIF'])
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', Contract::ETAT['ACTIF'])
            ;
        }else {
            $query
                ->join('c.agency','a')
                ->andWhere('a.etat = :etat')
                ->setParameter('etat', Agency::ETAT['ACTIF'])
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', Contract::ETAT['ACTIF'])
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * Compte le nombre de contrats
     * @param Agency|null $agency
     * @return integer
     */
    public function findCount(?Agency $agency)
    {
        $query = $this->agency($agency)->select('COUNT(c.uuid)');
        return (int)$query->getQuery()->getSingleScalarResult();
    }

        /**
     * Compter en fontion des parametres
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @param string|null $locataire
     * @return Contract[]
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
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
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Compter en fontion des parametres
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @param string|null $locataire
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data)
    {
        $query = $this->agency($agency)->select('COUNT(c.uuid)');
        $query = $query
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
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
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }

        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
     * Recupere les contrats en fonction du mois du loyer
     * @param Agency $agency
     * @param string $mois
     * @return Contract[]
     */
    public function with(Agency $agency, string $mois)
    {
        $query = $this->agency($agency);
        $query 
            ->join('c.invoices','i')
            ->join('i.rent','r')
            ->andWhere('r.mois = :mois')
            ->setParameter('mois', $mois)
            ->setMaxResults(30)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Filtrer les contrats
     * @param object $data
     * @param User|null $user
     * @param string|null $tenant
     * @param Agency $agency
     * @return Contract[]
     */
    public function findFilter(object $data, ?int $tenant = null, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('c.rental', 'r')
                ->leftJoin('r.house', 'ho')
                ->leftJoin('ho.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('c.tenant', 't')
                ->andWhere('t.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('c.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('c.rental', 'r')
                ->join('r.house', 'h')
                ->andWhere('h.id = :uuidH')
                ->setParameter('uuidH', $data->bien);
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->join('c.rental', 'rent')
                ->join('rent.house', 'ho')
                ->join('ho.owner', 'o')
                ->andWhere('o.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("c.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(c.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(c.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('c.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("c.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('c.dateSign', $this->type->trim($data->ordre))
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
            return $this->createQueryBuilder('c')
                ->andWhere('c.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('c');
    }

    // /**
    //  * @return Contract[] Returns an array of Contract objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('c.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Contract
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}