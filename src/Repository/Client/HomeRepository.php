<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Client\Home;
use App\Entity\Admin\Agency;
use App\Entity\Client\Promotion;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Home|null find($id, $lockMode = null, $lockVersion = null)
 * @method Home|null findOneBy(array $criteria, array $orderBy = null)
 * @method Home[]    findAll()
 * @method Home[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class HomeRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Home::class);
    }

    /**
     * Liste des maisons / appartements indisponible par promotion
     * @param Agency|null $agency
     * @param Promotion|null $promotion
     * @return Home[]
     */
    public function findIndisponible(?Agency $agency, ?Promotion $promotion)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('h.etat <> :etat')
            ->setParameter('etat', Home::ETAT['DISPONIBLE'])
        ;
        if (isset($promotion) && $promotion) {
            $query = $query
                ->join('h.promotion', 'p')
                ->andWhere('p.id = :uuid')
                ->setParameter('uuid', $promotion)
            ;
        }
        return $query->getQuery()->getResult();
    }

        /**
     * Compter ou faire la somme du nombre de maison ou le montant de vente
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $type
     * @param string|null $etat
     * @param string|null $promotion
     * @return integer
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $type, ?string $etat, $data)
    {
        $query = $this->agency($agency);
        // if (isset($type) && TypeVariable::is_not_null($type) && $type === 'COUNT') {
        //     $query = $this->agency($agency)->select('COUNT(h.uuid)');
        // }
        // if (isset($type) && TypeVariable::is_not_null($type) && $type === 'SUM') {
        //     $query = $this->agency($agency)->select('SUM(h.montant) as montant');
        // }
        $query = $query
            ->join('h.promotion', 'p')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('p.id = :promotionId')
                ->setParameter('promotionId', $data->name);
        }
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if (isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null) {
            $query = $query
                ->andWhere('h.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if (isset($promotion) && TypeVariable::is_not_null($promotion) && $promotion) {
            $query = $query
                ->join('h.promotion', 'p')
                ->andWhere('LOWER(p.libelle) LIKE :lib')
                ->setParameter('lib', '%' . $promotion . '%')
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * Compter ou faire la somme du nombre de maison ou le montant de vente
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $type
     * @param string|null $etat
     * @param string|null $promotion
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $type, ?string $etat, $data)
    {
        if (isset($type) && TypeVariable::is_not_null($type) && $type === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(h.uuid)');
        }
        if (isset($type) && TypeVariable::is_not_null($type) && $type === 'SUM') {
            $query = $this->agency($agency)->select('SUM(h.montant) as montant');
        }
        $query = $query
            ->join('h.promotion', 'p')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('p.id = :promotionId')
                ->setParameter('promotionId', $data->name);
        }
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if (isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null) {
            $query = $query
                ->andWhere('h.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if (isset($promotion) && TypeVariable::is_not_null($promotion) && $promotion) {
            $query = $query
                ->join('h.promotion', 'p')
                ->andWhere('LOWER(p.libelle) LIKE :lib')
                ->setParameter('lib', '%' . $promotion . '%')
            ;
        }
        return (int) $query->getQuery()->getSingleScalarResult();
    }

    /**
     * Filtre des maisons
     * @param object $data
     * @param Promotion|null $promotion
     * @param Agency $agency
     * @return Home[]
     */
    public function findFilter(object $data, ?Promotion $promotion, Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($promotion) && $promotion) {
            $subPromotions = $promotion->getSousPromotions();
            $query = $query
                ->join('h.promotion', 'p')
                ->andWhere('p.id = :uuid')
                ->orWhere('p IN (:subPromotions)')
                ->setParameter('uuid', $promotion->getId())
                ->setParameter('subPromotions', $subPromotions);
            ;
        }
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->join('h.promotion', 'pro')
                ->andWhere('LOWER(pro.libelle) LIKE :libelle')
                ->setParameter('libelle', '%' . $this->type->trim($data->name) . '%')
            ;
        }
        if (isset($data->promotionId) && TypeVariable::is_not_null($data->promotionId) && $data->promotionId) {
            $query = $query
                ->join('h.promotion', 'promotion')
                ->andWhere('promotion.id = :uuid')
                ->setParameter('uuid', $data->promotionId)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('h.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien) {
            $query = $query
                ->andWhere('LOWER(h.ilot) LIKE :ilot')
                ->setParameter('ilot', $this->type->trim($data->bien))
            ;
        }
        if (isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre) {
            $query = $query
                ->andWhere('LOWER(h.lot) LIKE :lot')
                ->setParameter('lot', $this->type->trim($data->autre))
            ;
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("h.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(h.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%')
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            $query = $query
                ->andWhere('LOWER(h.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if (isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min) {
            $query = $query
                ->andWhere('h.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if (isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max) {
            $query = $query
                ->andWhere("h.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('h.lot', $this->type->trim($data->ordre))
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
     * @return Home[]
     */
    public function findHomeByPromotion(Agency $agency, ?Promotion $promotion, ?string $type)
    {
        $query = $this->agency($agency);
        if (isset($promotion) && $promotion) {
            $subPromotions = $promotion->getSousPromotions();
            $query = $query
                ->join('h.promotion', 'p')
                ->andWhere('p.id = :uuid')
                ->orWhere('p IN (:subPromotions)')
                ->setParameter('uuid', $promotion->getId())
                ->setParameter('subPromotions', $subPromotions);
            ;
            
            if ($type === 'PLANNING') {
                $query = $query
                    ->leftJoin('h.tasks', 'task')
                    ->andWhere('task.id IS NULL');
            }
            if ($type === 'LIST') {
                $query = $query
                    ->leftJoin('h.tasks', 'task')
                    ->andWhere('task.id IS NOT NULL');
            }
            $query = $query
            ->orderBy('p.id', 'DESC')
            ->setMaxResults(100);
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

    // /**
    //  * @return Home[] Returns an array of Home objects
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
    public function findOneBySomeField($value): ?Home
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