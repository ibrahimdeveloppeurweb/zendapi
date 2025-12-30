<?php

namespace App\Repository\Trustee;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\MandateSyndic;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MandateSyndic>
 *
 * @method MandateSyndic|null find($id, $lockMode = null, $lockVersion = null)
 * @method MandateSyndic|null findOneBy(array $criteria, array $orderBy = null)
 * @method MandateSyndic[]    findAll()
 * @method MandateSyndic[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MandateSyndicRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, MandateSyndic::class);
        $this->type = $type;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(MandateSyndic $entity, bool $flush = true): void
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
    public function remove(MandateSyndic $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
    * @return MandateSyndic[] Returns an array of Mandate objects
    */
    public function findFilter($data, $agency, $trustee=null)
    {
        $query = $this->agency($agency);
        if($trustee){
            $query = $query
                ->join('m.trustee', 't')
                ->andWhere('t.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }

        if(isset($data->periodicite) && TypeVariable::is_not_null($data->periodicite) && $data->periodicite){
            $query = $query
                ->andWhere("m.periodicite = :periodicite")
                ->setParameter('periodicite', $data->periodicite)
            ;
        }

        if(isset($data->typeHonoraire) && TypeVariable::is_not_null($data->typeHonoraire) && $data->typeHonoraire){
            $query = $query
                ->andWhere("m.typeHonoraire = :typeHonoraire")
                ->setParameter('typeHonoraire', $data->typeHonoraire)
            ;
        }

        if(isset($data->honoraires) && TypeVariable::is_not_null($data->honoraires) && $data->honoraires){
            $query = $query
                ->andWhere("m.honoraires = :honoraires")
                ->setParameter('honoraires', $data->honoraires)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('m.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }

        if(isset($data->anneeEx) && TypeVariable::is_not_null($data->anneeEx) && $data->anneeEx){
            $query = $query
                ->andWhere("m.anneeEx = :anneeEx")
                ->setParameter('anneeEx', $data->anneeEx)
            ;
        }
        
        if(isset($data->date) && TypeVariable::is_not_null($data->date) && $data->date){
            $date = new \DateTime($this->type->trim($data->date));
            $query = $query
                ->andWhere('m.date = :date')
                ->setParameter('date', $date)
            ;
        }
        
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('m.dateD >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('m.dateF <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("m.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(m.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(m.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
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
            return $this->createQueryBuilder('m')
                ->andWhere('m.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('m');
    }
}
