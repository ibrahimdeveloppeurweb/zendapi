<?php

namespace App\Repository\Accounting;

use App\Entity\Accounting\PlanModel;
use App\Helpers\EntityHelper;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PlanModel>
 *
 * @method PlanModel|null find($id, $lockMode = null, $lockVersion = null)
 * @method PlanModel|null findOneBy(array $criteria, array $orderBy = null)
 * @method PlanModel[]    findAll()
 * @method PlanModel[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PlanModelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlanModel::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(PlanModel $entity, bool $flush = true): void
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
    public function remove(PlanModel $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findCurrentModel() {
        $query = $this->createQueryBuilder('a');
        $query = $query->andWhere('a.etat = :etat')
                    ->setParameter('etat', EntityHelper::ETAT['ACTIF'])
        ;
        return $query->getQuery()->getOneOrNullResult();
    }

    // /**
    //  * @return PlanModel[] Returns an array of PlanModel objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('p.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?PlanModel
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
