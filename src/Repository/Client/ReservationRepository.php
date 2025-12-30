<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Prospect;
use App\Entity\Client\Reservation;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Reservation>
 *
 * @method Reservation|null find($id, $lockMode = null, $lockVersion = null)
 * @method Reservation|null findOneBy(array $criteria, array $orderBy = null)
 * @method Reservation[]    findAll()
 * @method Reservation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ReservationRepository extends ServiceEntityRepository
{

    /** @var TypeVariable $type */    
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Filter les Reservations
     * @param object $data
     * @param Agency|null $agency
     * @return Reservation[]
     */
    public function findAttribution($agency, $user, $data, $prospect)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.prospect','p')
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u');

        if(isset($prospect) && TypeVariable::is_not_null($prospect) && $prospect){
            $query = $query
                ->andWhere('p.id = :prospectUuid')
                ->setParameter('prospectUuid', $prospect->getId())
            ;
        }
        // if(isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status){
        //     $data->status = $data->status == "VENTE" ? "ACHAT" : "LOCATION";
        //     $query = $query
        //         ->andWhere('p.status = :status')
        //         ->setParameter('status', Prospect::STATUS[$data->status])
        //     ;
        // }
        // if(isset($data->archiver) && TypeVariable::is_not_null($data->archiver) && $data->archiver){
        //     $query = $query
        //         ->andWhere('p.archiver = :archiver')
        //         ->setParameter('archiver', Prospect::ARCHIVER[$data->archiver])
        //     ;
        // }
        // if(isset($user) && TypeVariable::is_not_null($user) &&$user){
        //     $query = $query
        //         ->andWhere('u.id = :uuid')
        //         ->setParameter('uuid', $user->getId())
        //     ;
        // }
        $query = $query->orderBy('r.createdAt', 'DESC');
        $query = $query->setMaxResults(100) ;

        return $query->getQuery()->getResult();
    }

        /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return Reservation[]
     */
    public function findRowBord($agency, $data, $type)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.prospect','p')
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

        return $query->getQuery()->getResult();
    }

    /**
     * Filter nombre de prospect
     * @param object $data
     * @param Agency|null $agency
     * @return float
     */
    public function findCountBord($agency, $data, $type)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.prospect','p')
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

        return count($query->getQuery()->getResult());
    }
    
    /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return Reservation[]
     */
    public function findBoard(?\DateTime $dateD, ?\DateTime $dateF, ?Agency $agency, ?int $count = null, ?string $etat = null, ?string $paye = null)
    {
        $query = $this->agency($agency);
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('r.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('r.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('r.etat = :etat')
                ->setParameter('etat', Reservation::ETAT[$etat])
            ;
        }
        if(isset($count) && TypeVariable::is_not_null($count) && (int)$count !== 0){
            $query = $query
                ->setMaxResults($count)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Filter les Reservations
     * @param object $data
     * @param Agency|null $agency
     * @return Reservation[]
     */
    public function findFilter(object $data, $agency, $type, $user, $archiver = 'NON')
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('r.prospect','p')
            ->leftJoin('r.options','op')
            ->leftJoin('op.lot','l')
            ->leftJoin('l.islet','i')
            ->leftJoin('i.subdivision','sub')
            ->leftJoin('op.home','ho')
            ->leftJoin('ho.promotion','pro')
            ->leftJoin('p.attribuates','a')
            ->leftJoin('a.user','u');

        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('p.status = :status')
                ->setParameter('status', Prospect::STATUS[$type])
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

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Reservation $entity, bool $flush = true): void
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
    public function remove(Reservation $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Reservation[] Returns an array of Reservation objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('f.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Reservation
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
