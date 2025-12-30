<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Building;
use App\Entity\Client\Promotion;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Building>
 *
 * @method Building|null find($id, $lockMode = null, $lockVersion = null)
 * @method Building|null findOneBy(array $criteria, array $orderBy = null)
 * @method Building[]    findAll()
 * @method Building[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BuildingRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Building::class);
    }

    /**
     * Filtrer un batiment
     * @param object $data
     * @param Promotion|null $promotion
     * @param Agency $agency
     * @return Building[]
     */
    public function findFilter(object $data, ?Promotion $promotion, Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($promotion) && $promotion) {
            $subPromotions = $promotion->getSousPromotions();
            $query = $query
                ->join('b.promotion', 'p')
                ->andWhere('p.id = :uuid')
                ->orWhere('p IN (:subPromotions)')
                ->setParameter('uuid', $promotion->getId())
                ->setParameter('subPromotions', $subPromotions);
            ;
        }
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->andWhere('LOWER(b.libelle) LIKE :libelle')
                ->setParameter('libelle', '%' . $this->type->trim($data->name) . '%')
            ;
        }
        if (isset($data->promotionId) && TypeVariable::is_not_null($data->promotionId) && $data->promotionId) {
            $query = $query
                ->join('b.promotion', 'promotion')
                ->andWhere('promotion.id = :uuid')
                ->setParameter('uuid', $data->promotionId)
            ;
        }
        if (isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre) {
            $query = $query
                ->join('b.promotion', 'p')
                ->andWhere('LOWER(p.libelle) LIKE :promo')
                ->setParameter('promo', '%' . $this->type->trim($data->autre) . '%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('b.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('b.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('b.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("b.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(b.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%')
            ;
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('b.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int) $data->count !== 0) {
            $query = $query
                ->setMaxResults($data->count)
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer les maisons en fonction des promotions
     * @param Agency $agency
     * @param Promotion|null $promotion
     * @return Building[]
     */
    public function findBuildingByPromotion(Agency $agency, ?Promotion $promotion)
    {
        $query = $this->agency($agency);
        if (isset($promotion) && $promotion) {
            $subPromotions = $promotion->getSousPromotions();
            $query = $query
                ->join('b.promotion', 'p')
                ->andWhere('p.id = :uuid')
                ->orWhere('p IN (:subPromotions)')
                ->setParameter('uuid', $promotion->getId())
                ->setParameter('subPromotions', $subPromotions);
            ;
        }
        $query = $query
            ->orderBy('b.id', 'DESC')
            ->setMaxResults(100)
        ;
        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('b')
                ->andWhere('b.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('b');
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Building $entity, bool $flush = true): void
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
    public function remove(Building $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Building[] Returns an array of Building objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('b.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Building
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}