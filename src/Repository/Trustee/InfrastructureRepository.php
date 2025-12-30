<?php

namespace App\Repository\Trustee;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\Infrastructure;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Infrastructure>
 *
 * @method Infrastructure|null find($id, $lockMode = null, $lockVersion = null)
 * @method Infrastructure|null findOneBy(array $criteria, array $orderBy = null)
 * @method Infrastructure[]    findAll()
 * @method Infrastructure[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InfrastructureRepository extends ServiceEntityRepository
{
    private $houseCoRepository;
    private $homeCoRepository;
    private $trusteeRepository;
    /** @var TypeVariable $type */
    private $type;
    public function __construct(
        ManagerRegistry $registry, 
        TypeVariable $type, 
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository,
        TrusteeRepository $trusteeRepository
        )
    {
        $this->type = $type;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        parent::__construct($registry, Infrastructure::class);
    }

    /**
     * @return Infrastructure[] Returns an array of Infrastructure objects
     */
    public function findFilter($data, $agency, $trustee=null)
    {
        $query = $this->agency($agency);

        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $trustee = $this->trusteeRepository->findOneByUuid($data->etat);
            $query = $query
                ->join('i.trustee', 't')
                ->andWhere('t.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }
        else if($trustee){
            $query = $query
                ->join('i.trustee', 't')
                ->andWhere('t.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }

        /*if(isset($data->homeCo) && TypeVariable::is_not_null($data->homeCo) && $data->homeCo){
            $homeCo = $this->homeCoRepository->findOneByUuid($data->homeCo);

            $query = $query
                ->join('i.houseCo', 'ho')
                ->andWhere('ho.id = :id')
                ->setParameter('id', $homeCo->getId())
            ;
        }*/

        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('LOWER(i.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->bien).'%')
            ;
        }

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $homeCo = $this->homeCoRepository->findOneByNom($data->name);

            $query = $query
                ->join('i.homeCo', 'ho')
                ->andWhere('ho.id = :id')
                ->setParameter('id', $homeCo->getId())
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('i.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }

        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere("i.type = :type")
                ->setParameter('type', \strtoupper($data->categorie))
            ;
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('i.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('i.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("i.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(i.code) LIKE :code')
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
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('i')
                ->andWhere('i.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('i');
    }
}
