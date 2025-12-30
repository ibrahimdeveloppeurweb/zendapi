<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Attribuate;
use App\Entity\Client\House;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Attribuate>
 *
 * @method Attribuate|null find($id, $lockMode = null, $lockVersion = null)
 * @method Attribuate|null findOneBy(array $criteria, array $orderBy = null)
 * @method Attribuate[]    findAll()
 * @method Attribuate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AttribuateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Attribuate::class);
    }

    /**
     * Recuperer les agents en fonction d'un prospect
     * @param Agency|null $agency
     * @param Prospect|null $prospect
     * @return Agent[]
     */
    public function findByUserHouse(?Agency $agency, ?User $user, ?House $house)
    {
        $query = $this->agency($agency);
        if(isset($user) && TypeVariable::is_not_null($user) && $user){
            $query = $query
                ->join('a.user', 'u')
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->join('a.house', 'h')
                ->andWhere('h.id = :uuid')
                ->setParameter('uuid', $house->getId())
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
            return $this->createQueryBuilder('a')
                ->andWhere('a.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('a');
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Attribuate $entity, bool $flush = true): void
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
    public function remove(Attribuate $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Attribuate[] Returns an array of Attribuate objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('a.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Attribuate
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
