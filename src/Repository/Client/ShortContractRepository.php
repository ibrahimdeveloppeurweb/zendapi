<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Rental;
use App\Entity\Client\Tenant;
use Doctrine\ORM\ORMException;
use App\Entity\Client\ShortContract;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<ShortContract>
 *
 * @method ShortContract|null find($id, $lockMode = null, $lockVersion = null)
 * @method ShortContract|null findOneBy(array $criteria, array $orderBy = null)
 * @method ShortContract[]    findAll()
 * @method ShortContract[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ShortContractRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, ShortContract::class);
        $this->type = $type;
    }

    public function findByBetwenPeriodeRental(Rental $rental, object $data): ?ShortContract
    {
        $query = $this->createQueryBuilder('sc');
        $query = $query
            ->join('sc.rental', 'r')
            ->andWhere('r.id = :idRental')
            ->setParameter('idRental', $rental)
            ->andWhere('sc.dateEntr >= :start')
            ->setParameter('start', new \DateTime($data->dateEntr))
            ->andWhere('sc.dateFin <= :end')
            ->setParameter('end', new \DateTime($data->dateFin))
        ;
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
            $query = $query->setMaxResults(30)  ;
        }


        return $query->getQuery()->getOneOrNullResult();
    }

    /**
     * Permet de recuperer tous les contrats a court termes concernant une locative n'ayant ete ni relisie ni expire
     * @param ShortContract $short
     * @param Rental $rental
     * @param Agency $agency
     * @return array
     */
    public function findNoResiliate(ShortContract $short, Rental $rental, Agency $agency): array
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('sc.rental', 'r')
            ->andWhere('sc.id <> :id')
            ->setParameter('id', $short)
            ->andWhere("sc.etat <> 'RESILIE' AND sc.etat <> 'EXPIRE'")
            ->andWhere('r.id = :idRental')
            ->setParameter('idRental', $rental)
        ;

        return $query->getQuery()->getResult();
    }

    /**
     * Filtrer les contrats
     * @param object $data
     * @param Tenant|null $tenant
     * @param Agency $agency
     * @return ShortContract[]
     */
    public function findFilter(object $data, ?Tenant $tenant, Agency $agency)
    {
        $query = $this->agency($agency);
        if(isset($tenant) && $tenant){
            $query = $query
                ->join('sc.tenant', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('sc.tenant', 't')
                ->andWhere('t.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('sc.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('sc.rental', 'r')
                ->join('r.house', 'h')
                ->andWhere('h.id = :uuidH')
                ->setParameter('uuidH', $data->bien);
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->join('sc.rental', 'rent')
                ->join('rent.house', 'ho')
                ->join('ho.owner', 'o')
                ->andWhere('o.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('sc.createdAt c :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('sc.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("sc.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(sc.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(sc.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('sc.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('sc.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("sc.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('sc.createdAt', $this->type->trim($data->ordre))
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
            return $this->createQueryBuilder('sc')
                ->andWhere('sc.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('sc');
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(ShortContract $entity, bool $flush = true): void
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
    public function remove(ShortContract $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return ShortContract[] Returns an array of ShortContract objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?ShortContract
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
