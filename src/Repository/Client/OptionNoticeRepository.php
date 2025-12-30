<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Entity\Client\Invoice;
use App\Entity\Client\OptionNotice;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method OptionNotice|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionNotice|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionNotice[]    findAll()
 * @method OptionNotice[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionNoticeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptionNotice::class);
    }

    /**
     * Verifier si un avis echeance existe pour un avis echeance de 
     * contrat TRIMESTRIEL, SEMESTRIEL ou ANNUEL
     * @param Contract $contract
     * @param Agency $agency
     * @param \DateTime $date
     * @return OptionNotice
     */
    public function findByMonth(Contract $contract, Agency $agency, \DateTime $date)
    {
        $query = $this->agency($agency);
        $query
            ->join('o.invoice', 'i')
            ->andWhere('i.contract = :contract')
            ->setParameter('contract', $contract)
            ->andWhere('o.type = :type')
            ->setParameter('type', OptionNotice::TYPE['LOYER'])
            ->andWhere('i.type = :typeI')
            ->setParameter('typeI', Invoice::TYPE['LOYER'])
            ->andWhere('i.date = :date')
            ->setParameter('date', $date)
        ;

        return $query->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('o')
                ->andWhere('o.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('o');
    }

    // /**
    //  * @return OptionNotice[] Returns an array of OptionNotice objects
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
    public function findOneBySomeField($value): ?OptionNotice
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
