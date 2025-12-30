<?php

namespace App\Repository\Admin;

use App\Entity\Admin\Package;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Package|null find($id, $lockMode = null, $lockVersion = null)
 * @method Package|null findOneBy(array $criteria, array $orderBy = null)
 * @method Package[]    findAll()
 * @method Package[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PackageRepository extends ServiceEntityRepository
{
     /** @var TypeVariable $type */
     private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Package::class);
        $this->type = $type;
    }
    
    /**
    * @return integer Returns an number of Package objects
    */
    public function findCountBoard($dateDeb, $dateFin, $etat)
    {
        $query = $this->createQueryBuilder('p')->select('COUNT(p.uuid)');
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('p.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat){
            $query = $query
                ->andWhere('p.etat <= :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return Package[] Returns an array of Package objects
    */
    public function findByEtat($agency, $etat)
    {
        $query = $this->agency($agency);
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('c.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        $query = $query->setMaxResults(10); 
        return $query->getQuery()->getResult();
    }

    /**
    * @return Package[] Returns an array of Package objects
    */

    /**
     * Filtre des formules
     * @param object $data
     * @return Package[]
     */
    public function findFilter(object $data)
    {
        $query = $this->createQueryBuilder('p');
        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type){
            $query = $query
                ->andWhere('p.type = :type')
                ->setParameter('type', Package::TYPE[$this->type->trim($data->type)])
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', Package::ETAT[$this->type->trim($data->etat)])
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('p.publier = :publier')
                ->setParameter('publier', Package::PUBLIER[$this->type->trim($data->categorie)])
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(p.libelle) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('p.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('p.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("p.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(p.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('p.createdAt', $this->type->trim($data->ordre))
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
    //  * @return Package[] Returns an array of Package objects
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
    public function findOneBySomeField($value): ?Package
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
