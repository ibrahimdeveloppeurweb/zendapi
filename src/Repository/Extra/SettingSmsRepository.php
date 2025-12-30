<?php

namespace App\Repository\Extra;

use App\Entity\Extra\SettingSms;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method SettingSms|null find($id, $lockMode = null, $lockVersion = null)
 * @method SettingSms|null findOneBy(array $criteria, array $orderBy = null)
 * @method SettingSms[]    findAll()
 * @method SettingSms[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SettingSmsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SettingSms::class);
    }
    

    /**
     * un parametre sms en fonction de (ADMIN ou AGENCY)
     * @return SettingSms Returns User objects
    */
    public function findBySetting($agency)
    {
        $query = $this->createQueryBuilder('s');
        if($agency){
            $query = $query     
                ->join('s.setting', 'se')                   
        		->innerJoin('se.agency','a')
                ->andWhere('a.id = :id')
                ->setParameter('id', $agency->getId())    
            ;
        }
        if($agency === null){
            $query = $query     
                ->join('s.setting', 'se')
                ->andWhere('se.agency IS NULL')
            ;
        }       
        return $query->getQuery()->getOneOrNullResult();
    }   


    // /**
    //  * @return SettingSms[] Returns an array of SettingSms objects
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
    public function findOneBySomeField($value): ?SettingSms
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
