<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Utils\TypeVariable;
use App\Entity\Client\Ticket;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Ticket|null find($id, $lockMode = null, $lockVersion = null)
 * @method Ticket|null findOneBy(array $criteria, array $orderBy = null)
 * @method Ticket[]    findAll()
 * @method Ticket[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TicketRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Ticket::class);
    }

    /**
     * @return integer Returns an number of Construction objects
     */
    public function findRowBoard($dateDeb, $dateFin, $agency)
    {
        $query = $this->agency($agency);
        if (isset ($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if (isset ($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @return integer Returns an number of Construction objects
     */
    public function findCountBoard($dateDeb, $dateFin, $agency)
    {
        $query = $this->agency($agency)->select('COUNT(t.uuid)');
        if (isset ($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if (isset ($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    /**
     * @return Ticket[]
     */
    public function findIndex($agency, $customer, $tenant, $owner, $house, $rental, $ressource, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('t.category', 'c')
            ->leftJoin('t.owner', 'o')
            ->leftJoin('t.tenant', 'te')
            ->leftJoin('t.customer', 'cu')
            ->leftJoin('t.house', 'h')
            ->leftJoin('t.rental', 'r')
            ->leftJoin('t.ressource', 're')
            ->leftJoin('t.user', 'u')
            ->leftJoin('t.service', 's')
        ;
        if(isset($customer) && $customer){
            $query = $query
                ->andWhere('cu.id = :customer')
                ->setParameter('customer', $customer->getId())
            ;
        }
        if(isset($tenant) && $tenant){
            $query = $query
                ->andWhere('te.id = :tenant')
                ->setParameter('tenant', $tenant->getId())
            ;
        }
        if(isset($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :owner')
                ->setParameter('owner', $owner->getId())
            ;
        }
        if(isset($house) && $house){
            $query = $query
                ->andWhere('h.id = :house')
                ->setParameter('house', $house->getId())
            ;
        }
        if(isset($rental) && $rental){
            $query = $query
                ->andWhere('r.id = :rental')
                ->setParameter('rental', $rental->getId())
            ;
        }
        if(isset($ressource) && $ressource){
            $query = $query
                ->andWhere('re.id = :ressource')
                ->setParameter('ressource', $ressource->getId())
            ;
        }
        if (isset($data->qualifier) && TypeVariable::is_not_null($data->qualifier)) {
          
            $query = $query
                ->andWhere('t.qualifier = :qualifier')
                ->setParameter('qualifier', $data->qualifier)
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            $query = $query
                ->andWhere('t.etat = :etat')
                ->setParameter('etat', $data->etat)
            ;
        }
        if (isset($data->status) && TypeVariable::is_not_null($data->status) && is_array($data->status)) {
            $query = $query
                ->andWhere('t.status = :status')
                ->setParameter('status', $data->status)
            ;
        }
        $query = $query->orderBy('t.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return Ticket[]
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
    * @return Ticket[] Returns an array of Ticket objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('t.category', 'c')
            ->leftJoin('t.owner', 'o')
            ->leftJoin('t.tenant', 'te')
            ->leftJoin('t.customer', 'cu')
            ->leftJoin('t.house', 'h')
            ->leftJoin('t.rental', 'r')
            ->leftJoin('t.ressource', 're')
            ->leftJoin('t.user', 'u')
            ->leftJoin('t.service', 's')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->name);
            
        }
        if (isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && is_array($data->categorie) && count($data->categorie) > 0) {
            $query = $query
                ->andWhere('c.id IN (:categories)')
                ->setParameter('categories', $data->categorie)
            ;
        }
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner) && is_array($data->owner) && count($data->owner) > 0) {
            $query = $query
                ->andWhere('o.id IN (:owner)')
                ->setParameter('owner', $data->owner)
            ;
        }
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant) && is_array($data->tenant) && count($data->tenant) > 0) {
            $query = $query
                ->andWhere('te.id IN (:tenants)')
                ->setParameter('tenants', $data->tenant)
            ;
        }
        if (isset($data->customer) && TypeVariable::is_not_null($data->customer) && is_array($data->customer) && count($data->customer) > 0) {
            $query = $query
                ->andWhere('cu.id IN (:customers)')
                ->setParameter('customers', $data->customer)
            ;
        }
        if (isset($data->house) && TypeVariable::is_not_null($data->house) && is_array($data->house) && count($data->house) > 0) {
            $query = $query
                ->andWhere('h.id IN (:houses)')
                ->setParameter('houses', $data->house)
            ;
        }
        if (isset($data->rental) && TypeVariable::is_not_null($data->rental) && is_array($data->rental) && count($data->rental) > 0) {
            $query = $query
                ->andWhere('r.id IN (:rentals)')
                ->setParameter('rentals', $data->rental)
            ;
        }
        if (isset($data->assinger) && TypeVariable::is_not_null($data->assinger) && is_array($data->assinger) && count($data->assinger) > 0) {
            $query = $query
                ->andWhere('u.id IN (:users)')
                ->setParameter('users', $data->assinger)
            ;
        }
        if (isset($data->service) && TypeVariable::is_not_null($data->service) && is_array($data->service) && count($data->service) > 0) {
            $query = $query
                ->andWhere('s.id IN (:services)')
                ->setParameter('services', $data->service)
            ;
        }
        if (isset($data->ressource) && TypeVariable::is_not_null($data->ressource) && is_array($data->ressource) && count($data->ressource) > 0) {
            $query = $query
                ->andWhere('re.id IN (:ressources)')
                ->setParameter('ressources', $data->ressource)
            ;
        }
        if(isset($data->reference) && TypeVariable::is_not_null($data->reference) && $data->reference){
            $query = $query
                ->andWhere('LOWER(t.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->reference).'%')
            ;
        }
        if(isset($data->date) && TypeVariable::is_not_null($data->date) && $data->date){
            $date = new \DateTime($this->type->trim($data->date));
            $query = $query
                ->andWhere('t.date >= :date')
                ->setParameter('date', $date)
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('t.qualifier = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->step) && TypeVariable::is_not_null($data->step) && $data->step){
            $query = $query
                ->andWhere('t.etat = :step')
                ->setParameter('step', $this->type->trim($data->step))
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





        // if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
        //     $dateD = new \DateTime($this->type->trim($data->dateD));
        //     $query = $query
        //         ->andWhere('t.date >= :dateD')
        //         ->setParameter('dateD', $dateD)
        //     ;
        // }
        
        // if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
        //     $dateF = new \DateTime($this->type->trim($data->dateF));
        //     $query = $query
        //         ->andWhere('t.date <= :dateF')
        //         ->setParameter('dateF', $dateF)
        //     ;
        // }
        // if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
        //     $query = $query
        //         ->andWhere('t.etat = :etat')
        //         ->setParameter('etat', $this->type->trim($data->etat))
        //     ;
        // }
        // if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
        //     $create = new \DateTime($this->type->trim($data->create));
        //     $query = $query
        //         ->andWhere("t.createdAt = :create")
        //         ->setParameter('create', $create)
        //     ;
        // }
        // if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
        //     $query = $query
        //         ->orderBy('t.date', $this->type->trim($data->ordre))
        //     ;
        // }
        // if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
        //     $query = $query
        //         ->setMaxResults($data->count)
        //     ;
        // }
        $query = $query->orderBy('t.createdAt', 'DESC');
        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }
    
    // /**
    //  * @return Ticket[] Returns an array of Ticket objects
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
    public function findOneBySomeField($value): ?Ticket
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