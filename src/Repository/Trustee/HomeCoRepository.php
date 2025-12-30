<?php

namespace App\Repository\Trustee;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\HomeCo;
use App\Repository\Trustee\HouseCoRepository;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;
use App\Repository\Trustee\TrusteeRepository;

/**
 * @extends ServiceEntityRepository<HomeCo>
 *
 * @method HomeCo|null find($id, $lockMode = null, $lockVersion = null)
 * @method HomeCo|null findOneBy(array $criteria, array $orderBy = null)
 * @method HomeCo[]    findAll()
 * @method HomeCo[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class HomeCoRepository extends ServiceEntityRepository
{
    private $houseCoRepository;
    private $trusteeRepository;
    /** @var TypeVariable $type */
    private $type;
    public function __construct(
        ManagerRegistry $registry, 
        TypeVariable $type, 
        HouseCoRepository $houseCoRepository,
        TrusteeRepository $trusteeRepository
        )
    {
        $this->type = $type;
        $this->houseCoRepository = $houseCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        parent::__construct($registry, HomeCo::class);
    }

    /**
     * @return HomeCo[] 
     * Returns an array of HomeCo objects
     */
    public function findFilter($data, $agency, $trustee=null,$ownerCo=null)
    {
        $query = $this->agency($agency);

        if(isset($data->etat) && TypeVariable::is_not_null($data->etat)){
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
                ->andWhere('t.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }

        if($ownerCo){
            $query = $query
                ->join('h.ownerCo', 'oc')
                ->andWhere('oc.id = :idc')
                ->setParameter('idc', $ownerCo->getId())
            ;
        }

        if(isset($data->houseCo) && TypeVariable::is_not_null($data->houseCo)){
            $houseCo = $this->houseCoRepository->findOneByUuid($data->houseCo);

            $query = $query
                ->join('h.houseCo', 'ho')
                ->andWhere('ho.id = :id')
                ->setParameter('id', $houseCo->getId())
            ;
        }

        if(isset($data->name) && TypeVariable::is_not_null($data->name)){
            $query = $query
                ->andWhere('LOWER(h.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }

        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie)){
            $query = $query
                ->andWhere('LOWER(h.type) LIKE :type')
                ->setParameter('type', '%'.$this->type->trim($data->categorie).'%')
            ;
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD)){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('h.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF)){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('h.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        
        if(isset($data->create) && TypeVariable::is_not_null($data->create)){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("h.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code)){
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
        /* if(isset($data->etat) && TypeVariable::is_not_null($data->etat)){
            $query = $query
                ->andWhere('LOWER(h.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        } */
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }


    /**
     * @return HomeCo[] 
     * Returns an array of HomeCo objects
     */
    public function findResidences($agency, $trustee=null)
    {
        $query = $this->agency($agency);
        if($trustee){
            $query = $query
                ->join('h.trustee', 't')
                ->andWhere('t.id = :id')
                ->andWhere('h.type != :type')
                ->setParameter('type', 'APPARTEMENT')
                ->setParameter('id', $trustee->getId())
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
