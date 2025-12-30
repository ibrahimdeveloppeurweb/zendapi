<?php

namespace App\Repository\Extra;

use App\Entity\Extra\SettingTemplate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method SettingTemplate|null find($id, $lockMode = null, $lockVersion = null)
 * @method SettingTemplate|null findOneBy(array $criteria, array $orderBy = null)
 * @method SettingTemplate[]    findAll()
 * @method SettingTemplate[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SettingTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SettingTemplate::class);
    }

    // /**
    //  * @return SettingTemplate[] Returns an array of SettingTemplate objects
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
    public function findOneBySomeField($value): ?SettingTemplate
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
