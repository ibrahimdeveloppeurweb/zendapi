<?php

namespace App\Repository\Trustee;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\HouseCo;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;
use App\Repository\Trustee\TrusteeRepository;

/**
 * @extends ServiceEntityRepository<HouseCo>
 *
 * @method HouseCo|null find($id, $lockMode = null, $lockVersion = null)
 * @method HouseCo|null findOneBy(array $criteria, array $orderBy = null)
 * @method HouseCo[]    findAll()
 * @method HouseCo[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class HouseCoRepository extends ServiceEntityRepository
{
    private $trusteeRepository;
    /** @var TypeVariable $type */
    private $type;
    public function __construct(
        ManagerRegistry $registry, 
        TypeVariable $type, 
        TrusteeRepository $trusteeRepository
        )
    {
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        parent::__construct($registry, HouseCo::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(HouseCo $entity, bool $flush = true): void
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
    public function remove(HouseCo $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @return HouseCo[] 
     * Returns an array of HouseCo objects
     */
    public function findFilter($data, $agency, $trustee=null)
    {
        $query = $this->agency($agency);

        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $trustee = $this->trusteeRepository->findOneByUuid($data->etat);
            $query = $query
                ->join('h.trustee', 't')
                ->andWhere('t.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }
        else if($trustee){
            $query = $query
                ->join('h.trustee', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $trustee->getId())
            ;
        }

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(h.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(h.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        } 

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("h.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(h.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('h.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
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
            return $this->createQueryBuilder('h')
                ->andWhere('h.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('h');
    }
}
