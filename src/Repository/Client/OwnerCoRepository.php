<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Client\OwnerCo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OwnerCo>
 *
 * @method OwnerCo|null find($id, $lockMode = null, $lockVersion = null)
 * @method OwnerCo|null findOneBy(array $criteria, array $orderBy = null)
 * @method OwnerCo[]    findAll()
 * @method OwnerCo[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OwnerCoRepository extends ServiceEntityRepository
{
       /** @var TypeVariable $type */
       private $type;
       public function __construct(ManagerRegistry $registry, TypeVariable $type)
       {
           $this->type = $type;
           parent::__construct($registry, OwnerCo::class);
       }



      /**
     * @param object $data
     * @param Agency $agency
     * @param User|null $user
     * @return OwnerCo[]
     */
    public function findFilter(object $data, Agency $agency,  $trustee=null, ?string $etatM=null)
    {
        $query = $this->agency($agency);
       
        $query = $query
            ->leftJoin('oc.trustee', 'tr')
            ->andWhere('tr.id = :id')
            ->setParameter('id', $trustee->getId())
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(oc.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('h.attribuates', 'AT')
                ->join('AT.user', 'U')
                ->andWhere('U.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('oc.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('oc.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('oc.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("oc.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(oc.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(oc.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->select('DISTINCT oc')
                ->orderBy('oc.nom', $this->type->trim($data->ordre))
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            if ($data->etat == "ACTICF" || $data->etat == "INACTICF"  ) {
                $query = $query
                    ->join('oc.houses', 'h')
                    ->join('h.mandate', 'm')
                    ->andWhere('m.etat = :etat')
                    ->setParameter('etat', $data->etat);
            }else {
                $query = $query
                    ->andWhere('h.mandate IS NULL');
            }
           
        }
        
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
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
            return $this->createQueryBuilder('oc')
                ->andWhere('oc.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('oc');
    }



    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(OwnerCo $entity, bool $flush = true): void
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
    public function remove(OwnerCo $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }



    // /**
    //  * @return OwnerCo[] Returns an array of OwnerCo objects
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
    public function findOneBySomeField($value): ?OwnerCo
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
