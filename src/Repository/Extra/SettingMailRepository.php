<?php

namespace App\Repository\Extra;

use App\Entity\Extra\SettingMail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method SettingMail|null find($id, $lockMode = null, $lockVersion = null)
 * @method SettingMail|null findOneBy(array $criteria, array $orderBy = null)
 * @method SettingMail[]    findAll()
 * @method SettingMail[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SettingMailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SettingMail::class);
    }
    
    /**
     * un parametre mail en fonction de (ADMIN ou AGENCY)
     * @return SettingMail Returns User objects
    */
    public function findBySetting($agency): ?SettingMail
    {
        $query = $this->createQueryBuilder('s');
        if($agency){
            $query = $query     
                ->join('s.setting', 'se')  
                ->innerJoin('se.agency','a')
                ->andWhere('a.id = :uuid')
                ->setParameter('uuid', $agency->getId())
            ;
        }
        if($agency == null){
            $query = $query     
                ->join('s.setting', 'se')      
                ->andWhere('se.agency IS NULL')
            ;
        }        
        return $query->getQuery()->getOneOrNullResult();
    }
    
    // /**
    //  * @return SettingMail[] Returns an array of SettingMail objects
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
    public function findOneBySomeField($value): ?SettingMail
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
