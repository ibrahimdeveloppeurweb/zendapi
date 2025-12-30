<?php

namespace App\Repository\Client;

use App\Entity\Client\MailSms;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MailSms>
 *
 * @method MailSms|null find($id, $lockMode = null, $lockVersion = null)
 * @method MailSms|null findOneBy(array $criteria, array $orderBy = null)
 * @method MailSms[]    findAll()
 * @method MailSms[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MailSmsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MailSms::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(MailSms $entity, bool $flush = true): void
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
    public function remove(MailSms $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }


    /**
    * @return MailSms[] Returns an array of Mandate objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->agency($agency);

        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type){
            $query = $query
                ->andWhere('m.type = :type')
                ->setParameter('type',$data->type)
            ;
        }
        if(isset($data->personaliseFiltre) && TypeVariable::is_not_null($data->personaliseFiltre) && $data->personaliseFiltre && $data->personaliseFiltre !== 'TOUT'){
            $query = $query
                ->andWhere('m.personalise = :personalise')
                ->setParameter('personalise', $data->personaliseFiltre);
        }
        if(isset($data->mois) && TypeVariable::is_not_null($data->mois) && $data->mois){
            $create = new \DateTime($data->mois);
            $query = $query
                ->andWhere("m.createdAt > :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->adresse) && TypeVariable::is_not_null($data->adresse) && $data->adresse){
            $query = $query->orderBy('m.createdAt', 'DESC');
            $respones = $query->getQuery()->getResult();
            $datas = [];
            foreach ($respones as $item) {
                foreach ($item->getDestinataire() as $email) {
                    if($email === $data->adresse){
                        $datas[] = $item;
                    }
                }
            }
        }
        if(isset($data->adresse) && TypeVariable::is_not_null($data->adresse) && $data->adresse){
            return $datas;
        }else{

            $query = $query->orderBy('m.createdAt', 'DESC');
            return $query->getQuery()->getResult();
        }
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return mailSms[] Returns an array of mailSms objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('m.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?mailSms
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}