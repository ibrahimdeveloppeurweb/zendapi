<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Agent;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Prospect;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Agent>
 *
 * @method Agent|null find($id, $lockMode = null, $lockVersion = null)
 * @method Agent|null findOneBy(array $criteria, array $orderBy = null)
 * @method Agent[]    findAll()
 * @method Agent[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AgentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Agent::class);
    }

    /**
     * Recuperer les agents en fonction d'un prospect
     * @param Agency|null $agency
     * @param Prospect|null $prospect
     * @return Agent[]
     */
    public function findProspect(?Agency $agency, Prospect $prospect, object $data)
    {
        $query = $this->agency($agency);
        if(isset($prospect) && TypeVariable::is_not_null($prospect) && $prospect){
            $query = $query
                ->join('a.attribuates', 'at')
                ->join('at.prospect', 'p')
                ->andWhere('p.id = :uuid')
                ->setParameter('uuid', $prospect->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL'){
        }else{
            $query = $query ->setMaxResults(10) ;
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
    public function add(Agent $entity, bool $flush = true): void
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
    public function remove(Agent $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Agent[] Returns an array of Agent objects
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
    public function findOneBySomeField($value): ?Agent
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
