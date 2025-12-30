<?php

namespace App\Repository\Trustee;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\Tantieme;
use App\Repository\Client\OwnerRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Tantieme>
 *
 * @method Tantieme|null find($id, $lockMode = null, $lockVersion = null)
 * @method Tantieme|null findOneBy(array $criteria, array $orderBy = null)
 * @method Tantieme[]    findAll()
 * @method Tantieme[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TantiemeRepository extends ServiceEntityRepository
{
    private $ownerRepository;
    private $typeTantiemeRepository;
    /** @var TypeVariable $type */
    private $type;
    public function __construct(
        ManagerRegistry $registry, 
        TypeVariable $type, 
        OwnerRepository $ownerRepository,
        TypeTantiemeRepository $typeTantiemeRepository
        )
    {
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        $this->ownerRepository = $ownerRepository;
        $this->type = $type;
        parent::__construct($registry, Tantieme::class);
    }

    /**
     * @return Tantieme[] Returns an array of HouseCo objects
     */
    public function findFilter($data, $agency, $trustee=null)
    {
        $query = $this->agency($agency);
        if($trustee){
            $query = $query
                ->join('t.trustee', 'tr')
                ->andWhere('tr.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }

        if(isset($data->owner) && TypeVariable::is_not_null($data->owner) && $data->owner){
            $owner = $this->ownerRepository->findOneByUuid($data->owner);

            $query = $query
                ->join('t.owner', 'o')
                ->andWhere('o.id = :id')
                ->setParameter('id', $owner->getId())
            ;
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('t.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("t.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }

        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(t.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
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
     * @return Tantieme[] Returns an array of HouseCo objects
     */
    public function findByTypeTantiemeStatus($trustee, $statut)
    {
        $query = $this->createQueryBuilder('t')
                      ->andWhere('t.trustee = :trustee')
                      ->setParameter('trustee', $trustee)
                    ;
        $query = $query
                ->join('t.trustee', 'tr')
                ->andWhere('tr.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        $type = $this->typeTantiemeRepository->findOneByStatut($statut);
        $query = $query
                ->join('t.typeTantieme', 'type')
                ->andWhere('type = :type')
                ->setParameter('type', $type)
            ;

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('t')
                ->andWhere('t.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('t');
    }
}
