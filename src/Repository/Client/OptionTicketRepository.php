<?php

namespace App\Repository\Client;

use App\Entity\Client\OptionTicket;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OptionTicket>
 *
 * @method OptionTicket|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionTicket|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionTicket[]    findAll()
 * @method OptionTicket[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionTicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionTicket::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(OptionTicket $entity, bool $flush = true): void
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
    public function remove(OptionTicket $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findByProcess($ticket, $etape)
    {
        $query = $this->createQueryBuilder('o');
        $query = $query
            ->leftJoin('o.ticket', 't')
            ->leftJoin('o.etape', 'e')
        ;

        if(isset($plainte) && TypeVariable::is_not_null($ticket) && $ticket){
            $query = $query
                ->andWhere('t.id = :ticketId')
                ->setParameter('ticketId', $ticket->getId())
            ;
        }
        if(isset($etape) && TypeVariable::is_not_null($etape) && $etape){
            $query = $query
                ->andWhere('e.libelle = :etape')
                ->setParameter('etape', $etape)
            ;
        }
        
        return $query->getQuery()->getOneOrNullResult();
    }

    // /**
    //  * @return OptionTicket[] Returns an array of OptionTicket objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('o.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?OptionTicket
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
