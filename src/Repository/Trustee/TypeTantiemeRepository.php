<?php

namespace App\Repository\Trustee;

use App\Entity\Trustee\TypeTantieme;
use App\Repository\Trustee\TrusteeRepository;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeTantieme>
 *
 * @method TypeTantieme|null find($id, $lockMode = null, $lockVersion = null)
 * @method TypeTantieme|null findOneBy(array $criteria, array $orderBy = null)
 * @method TypeTantieme[]    findAll()
 * @method TypeTantieme[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TypeTantiemeRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    private $trusteeRepository;
    public function __construct(ManagerRegistry $registry, TypeVariable $type, TrusteeRepository $trusteeRepository)
    {
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        parent::__construct($registry, TypeTantieme::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(TypeTantieme $entity, bool $flush = true): void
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
    public function remove(TypeTantieme $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @return HomeCo[] 
     * Returns an array of HomeCo objects
     */
    public function findTypeTantiemeByTrustee($trustee)
    {
        if($trustee){
            $query = $this->createQueryBuilder('t')
                          ->join('t.trustee', 'tr')
                          ->andWhere('tr.id = :id')
                          ->setParameter('id', $trustee->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }
}
