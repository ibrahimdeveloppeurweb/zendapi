<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Owner;
use App\Entity\Client\Tenant;
use App\Entity\Client\Payment;
use App\Entity\Client\Contract;
use App\Entity\Client\Invoice;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Tenant|null find($id, $lockMode = null, $lockVersion = null)
 * @method Tenant|null findOneBy(array $criteria, array $orderBy = null)
 * @method Tenant[]    findAll()
 * @method Tenant[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TenantRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Tenant::class);
    }

    /**
     * @param Agency|null $agency
     * @return Tenant[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('t.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer un locataire si il vous est attribuer
     * @param User|null $user
     * @param owner|null $user
     * @param Agency|null $agency
     * @return Tenant[]
     */
    public function findByAttribution(?User $user, $data, $agency, $owner = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('t.contracts', 'c')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h');
        if (isset($owner) && TypeVariable::is_not_null($owner) && $owner) {
            $query = $query
                ->leftJoin('h.owner', 'o')
                ->andWhere('o.id = :uuid')
                ->setParameter('uuid', $user->getId());
        }
        if (isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false) {
            $query = $query
                ->leftJoin('h.attribuates', 'at')
                ->leftJoin('at.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId());
        }
         /*
        * 🔥 Gestion ARCHIVE / NON_ARCHIVE
        * On applique ce filtre AVANT les autres
        */
        if (isset($data->type) && TypeVariable::is_not_null($data->type)) {

            if ($data->type === 'ARCHIVE') {
                 $query->andWhere('t.archive = :etatArchive')
                    ->setParameter('etatArchive', Tenant::ARCHIVE['OUI']);
            }

            if ($data->type === 'NON_ARCHIVE') {
                $query->andWhere('t.archive = :etatArchive')
                    ->setParameter('etatArchive', Tenant::ARCHIVE['NON']);
            }
        }
        if (isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL') {
        } else {
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('t.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Tenant[]
     */
    public function findReport(object $data, Agency $agency)
    {
        $query = $this->agency($agency);

        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%' . $this->type->trim($data->name) . '%');
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->leftJoin('t.contracts', 'c')
                ->leftJoin('c.invoices', 'i')
                ->leftJoin('i.payments', 'p')
                ->andWhere('c.etat <> :etat')
                ->setParameter('etat', Contract::ETAT['INACTIF'])
                ->andWhere('p.etat = :etatP')
                ->setParameter('etatP', Payment::ETAT['VALIDE'])
                ->andWhere('p.date >= :dateD')
                ->setParameter('dateD', $dateD);
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->leftJoin('t.contracts', 'c1')
                ->leftJoin('c1.invoices', 'i1')
                ->leftJoin('i1.payments', 'p1')
                ->andWhere('c1.etat <> :etat')
                ->setParameter('etat', Contract::ETAT['INACTIF'])
                ->andWhere('p1.etat = :etatP')
                ->setParameter('etatP', Payment::ETAT['VALIDE'])
                ->andWhere('p1.date <= :dateF')
                ->setParameter('dateF', $dateF);
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->leftJoin('t.contracts', 'c2')
                ->leftJoin('c2.invoices', 'i2')
                ->leftJoin('i2.payments', 'p2')
                ->andWhere('c2.etat <> :etat')
                ->setParameter('etat', Contract::ETAT['INACTIF'])
                ->andWhere('p2.etat = :etatP')
                ->setParameter('etatP', Payment::ETAT['VALIDE'])
                ->andWhere("p2.createdAt = :create")
                ->setParameter('create', $create);
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('t.nom', $this->type->trim($data->ordre));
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
     * @param string|null $etat
     * @return Tenant[]
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('t.contracts', 'c')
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
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        if (isset($etat) && $etat !== null) {
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $etat);
        }
        return $query->getQuery()->getResult();
    }
    

    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data=null): int
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('t.contracts', 'c')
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
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        if (isset($etat) && $etat !== null) {
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $etat);
        }
        return count($query->getQuery()->getResult());
    }

    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency $agency
     * @return Tenant[]
     */
    public function findArrayBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        return $query->orderBy('t.id', 'DESC')->getQuery()->setMaxResults(10)->getResult();
    }

    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency $agency
     * @param boolean|null $verif
     * @return Tenant[]
     */
    public function findBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, Agency $agency, ?bool $verif)
    {
        $query = $this->agency($agency);
        if ($verif) {
            $query = $query
                ->innerJoin('t.contracts', 'c')
                ->innerJoin('c.invoices', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', 'IMPAYE');
        }
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        return $query->getQuery()->setMaxResults(10)->getResult();
    }

    /**
     * @param object $data
     * @param User $user
     * @param Agency $agency
     * @return Tenant[]
     */
    public function findFilter(object $data, Agency $agency, ?User $user = null, ?bool $resilier = false)
    {
        $query = $this->agency($agency);
        if (isset($resilier) && TypeVariable::is_not_null($resilier) && $resilier === true) {
            // Vérifier que tous les contrats du locataire sont résiliés
            $query = $query
                ->join('t.contracts', 'c') // Joindre les contrats du locataire
                ->andWhere('c.etat = :resilie') // Vérifier que l'état des contrats est "RESILIE"
                ->groupBy('t.id') // Regrouper par locataire
                ->having('COUNT(c.id) > 0') // S'assurer qu'il y a des contrats
                ->having('COUNT(c.id) = SUM(CASE WHEN c.etat = :resilie THEN 1 ELSE 0 END)') // Vérifier que tous les contrats sont résiliés
                ->setParameter('resilie', Contract::ETAT['RESILIE']); // Remplacer par la constante correspondant à "RESILIE"
        }
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%' . $this->type->trim($data->name) . '%');
        }
        if (isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien) {
            $query = $query
                ->join('t.contracts', 'c')
                ->join('c.rental', 'r')
                ->join('r.house', 'h')
                ->andWhere('h.id = :uuidH')
                ->setParameter('uuidH', $data->bien);
        }
        if (isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre) {
            $query = $query
                ->join('t.contracts', 'contr')
                ->join('contr.rental', 'rent')
                ->join('rent.house', 'ho')
                ->join('ho.owner', 'o')
                ->andWhere('o.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
        }
        if (isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false) {
            $query = $query
                ->leftJoin('t.contracts', 'st')
                ->leftJoin('st.rental', 'la')
                ->leftJoin('la.house', 'es')
                ->leftJoin('es.attribuates', 'at')
                ->leftJoin('at.user', 're')
                ->andWhere('re.id = :user')
                ->setParameter('user', $user->getId());
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('t.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateD);
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateF);
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("t.createdAt = :create")
                ->setParameter('create', $create);
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(t.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%');
        }
        if (isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie) {
            $query = $query
                ->andWhere('LOWER(t.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie));
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('t.nom', $this->type->trim($data->ordre));
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            if ($data->etat === "AUCUN") {
                $query = $query
                    ->leftJoin('t.contracts', 'c')
                    ->andWhere('c IS NULL');
            } else {
                $query = $query
                    ->leftJoin('t.contracts', 'c')
                    ->andWhere('c.etat = :etatContrat')
                    ->setParameter('etatContrat', Contract::ETAT['ACTIF'])
                    ->andWhere('c.periodicite = :periodicite')
                    ->setParameter('periodicite', Contract::PERIODICITE[$data->etat]);
            }
        }
        // $query = $query
        //     ->join('t.contracts', 'C')
        //     ->andWhere('C.etat <> :ETAT')
        //     ->setParameter('ETAT', Contract::ETAT['RESILIE']);

        if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0) {
            $query = $query
                ->setMaxResults($data->count);
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer tous les locataires d'un prorietaire
     * @param Owner $owner
     * @param Agency $agency
     * @return void
     */
    public function findAllTenantByOwner(Owner $owner, Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($owner) && $owner) {
            $query = $query
                ->leftJoin('t.contracts', 'c')
                ->join('c.rental', 'r')
                ->join('r.house', 'h')
                ->join('h.owner', 'o')
                ->andWhere('o.id = :owner')
                ->setParameter('owner', $owner->getId());
        }
        return $query->getQuery()->getResult();
    }

    public function findAllTenant(object $data, Agency $agency)
    {

        $query = $this->agency($agency);



        if ($data->type === 'ENTREE') {
            $query->leftJoin('t.contracts', 'c')
                ->join('c.rents', 'r')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT['IMPAYE'])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['ENTREE']);
            return $query->getQuery()->getResult();
        } else if ($data->type === 'LOYER') {
            $query->leftJoin('t.contracts', 'c')
                ->join('c.rents', 'r')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT['IMPAYE'])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['LOYER']);
            return $query->getQuery()->getResult();
        } else if ($data->type === 'PENALITY') {
            $query->leftJoin('t.contracts', 'c')
                ->join('c.rents', 'r')
                ->join('r.invoice', 'i')
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT['IMPAYE'])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['PENALITE']);
            return $query->getQuery()->getResult();
        }
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('t')
                ->andWhere('t.agency = :agency')
                ->setParameter('agency', $agency);
        }
        return $this->createQueryBuilder('t');
    }
}
