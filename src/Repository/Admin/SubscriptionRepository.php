<?php

namespace App\Repository\Admin;

use App\Entity\Admin\Package;
use App\Entity\Admin\Subscription;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Subscription|null find($id, $lockMode = null, $lockVersion = null)
 * @method Subscription|null findOneBy(array $criteria, array $orderBy = null)
 * @method Subscription[]    findAll()
 * @method Subscription[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SubscriptionRepository extends ServiceEntityRepository
{
    
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Subscription::class);
        $this->type = $type;
    }

    /**
    * @return Subscription[] Returns an array of Subscription objects
    */
    public function findByFacturation()
    {
        $query = $this->createQueryBuilder('s');
        $query = $query
            ->join('s.package', 'p')
            ->andWhere('p.pack = :pack')
            ->setParameter('pack', Package::PACK['FACTURATION'])
            ->andWhere('s.etat = :etat')
            ->setParameter('etat', Subscription::ETAT['VALIDE'])
        ;
        return $query->getQuery()->getResult();
    } 

    /**
    * @return Subscription[] Returns an array of Subscription objects
    */
    public function findArrayBoard($dateDeb, $dateFin, $etat)
    {
        $query = $this->createQueryBuilder('s');
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('s.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('s.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('s.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        $query = $query ->orderBy('s.createdAt', 'DESC');
        return $query->getQuery()->setMaxResults(10)->getResult();
    } 

    /**
    *renvoi la liste des souscription valide 
    * @return Subscription[] Returns an array of Subscription objects
    */
    public function findSuscriptionValide()
    {
        return $this->createQueryBuilder('s')
            ->Where('s.etat = :etat')
            ->setParameter('etat', 'VALIDE')
            ->getQuery()
            ->getResult();
            ;
    } 

    

    /**
    * @return float Returns an number of Subscription objects
    */
    public function findTotalBoardDefault($dateDeb, $dateFin, $etat)
    {
        $query = $this->createQueryBuilder('s')->select('SUM(s.montant) as montant');
        if(isset($dateDeb) && $dateDeb){
            $dateD = new \DateTime($this->type->trim($dateDeb));
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $dateF = new \DateTime($this->type->trim($dateFin));
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('s.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
    * @return integer Returns an number of Subscription objects
    */
    public function findCountBoard($dateDeb, $dateFin, $etat)
    {
        $query = $this->createQueryBuilder('s')->select('COUNT(s.uuid)');
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('s.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('s.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat){
            $query = $query
                ->andWhere('s.etat <= :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Subscription[] Returns an array of Subscription objects
    */
    public function findFilter($data, $agency)
    {
        $query = $this->createQueryBuilder('s');

        if(isset($agency) && $agency){
            $query = $query
                ->join('s.agency', 'a')
                ->andWhere('a.id = :uuid')
                ->setParameter('uuid', $agency)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('s.agency', 'a')
                ->andWhere('LOWER(a.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(s.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('s.etat = :etat')
                ->setParameter('etat',  $this->type->trim($data->etat))
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("s.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(s.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('s.createdAt', $data->ordre)
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return Subscription[] Returns an array of Subscription objects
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
    public function findOneBySomeField($value): ?Subscription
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
