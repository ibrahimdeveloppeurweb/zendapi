<?php

namespace App\Repository\Budget;

use App\Entity\Budget\LoadCategory;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Budget\Budget;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LoadCategory>
 *
 * @method LoadCategory|null find($id, $lockMode = null, $lockVersion = null)
 * @method LoadCategory|null findOneBy(array $criteria, array $orderBy = null)
 * @method LoadCategory[]    findAll()
 * @method LoadCategory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LoadCategoryRepository extends ServiceEntityRepository
{
      /** @var TypeVariable $type */
      private $type;
      public function __construct(ManagerRegistry $registry, TypeVariable $type)
     {
         $this->type = $type;
        parent::__construct($registry, LoadCategory::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(LoadCategory $entity, bool $flush = true): void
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
    public function remove(LoadCategory $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

     /**
     * @param object $data
     * @param Agency $agency
     * @return LoadCategory[]
     */
    public function findFilter(object $data, Agency $agency)
    {

        $query = $this->agency($agency);

        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('LOWER(l.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$this->type->trim($data->autre).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('l.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('l.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('l.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("l.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(l.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('l.id', $data->ordre)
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
            return $this->createQueryBuilder('l')
                ->andWhere('l.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('l');
    }

    // /**
    //  * @return LoadCategory[] Returns an array of LoadCategory objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('l.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?LoadCategory
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
