<?php

namespace App\Repository\Trustee;

use App\Entity\Trustee\FundsPayment;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Trustee\FundsApealRepository;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FundsPayment>
 *
 * @method FundsPayment|null find($id, $lockMode = null, $lockVersion = null)
 * @method FundsPayment|null findOneBy(array $criteria, array $orderBy = null)
 * @method FundsPayment[]    findAll()
 * @method FundsPayment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FundsPaymentRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    private $ownerRepository;
    private $fundsApealRepository;
    private $treasuryRepository;
    private $ownerCoRepository;
    public function __construct(
        ManagerRegistry $registry, 
        TypeVariable $type, 
        OwnerRepository $ownerRepository,
        FundsApealRepository $fundsApealRepository,
        TreasuryRepository $treasuryRepository,
        OwnerCoRepository $ownerCoRepository
        )
    {
        parent::__construct($registry, FundsPayment::class);
        $this->type = $type;
        $this->ownerRepository = $ownerRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->ownerCoRepository = $ownerCoRepository;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(FundsPayment $entity, bool $flush = true): void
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
    public function remove(FundsPayment $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
    * @return FundsPayment[] Returns an array of Mandate objects
    */
    public function findFilter($data, $agency, $trustee=null)
    {
        $query = $this->agency($agency);
        
        
        if($trustee){
            $query = $query
                ->leftJoin('f.trustee', 't')
                ->andWhere('t.id = :idT')
                ->setParameter('idT', $trustee->getId())
            ;
        }

        if(isset($data->fundsApeal) && TypeVariable::is_not_null($data->fundsApeal) && $data->fundsApeal){
            $fundsApeal = $this->fundsApealRepository->findByUuid($data->fundsApeal);
            if($fundsApeal){
                $query = $query
                    ->leftJoin('f.fundsApeal', 'fa')
                    ->andWhere('fa.id = :idF')
                    ->setParameter('idF', $fundsApeal->getId())
                ;
            }
        }

        if(isset($data->owner) && TypeVariable::is_not_null($data->owner) && $data->owner){
            $owner = $this->ownerRepository->findOneByName($data->owner);
            if($owner){
                $query = $query
                    ->leftJoin('f.owner', 'o')
                    ->andWhere('o.id = :idC')
                    ->setParameter('idC', $owner->getId())
                ;
            }
        }
        
        if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && $data->uuid){
            $ownerCo = $this->ownerCoRepository->findOneByUuid($data->uuid);
            if($ownerCo){
                $query = $query
                    ->leftJoin('f.ownerCo', 'oc')
                    ->andWhere('oc.id = :id')
                    ->setParameter('id', $ownerCo->getId())
                ;
            }
        }

        if(isset($data->treasury) && TypeVariable::is_not_null($data->treasury) && $data->treasury){
            $treasury = $this->treasuryRepository->findByUuid($data->treasury);
            if($treasury){
                $query = $query
                    ->join('f.treasury', 't')
                    ->andWhere('t.id = :id')
                    ->setParameter('id', $treasury->getId())
                ;
            }
        }

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(f.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$this->type->trim($data->name).'%')
            ;
        }

        if(isset($data->periode) && TypeVariable::is_not_null($data->periode) && $data->periode){
            $query = $query
                ->andWhere('LOWER(f.periode) LIKE :periode')
                ->setParameter('periode', '%'.$this->type->trim($data->periode).'%')
            ;
        }

        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(f.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }

        if(isset($data->montant) && TypeVariable::is_not_null($data->montant) && $data->montant){
            $query = $query
                ->andWhere("f.montant = :montant")
                ->setParameter('montant', $data->montant)
            ;
        }

        if(isset($data->montant) && TypeVariable::is_not_null($data->montant) && $data->montant){
            $query = $query
                ->andWhere("f.montant = :montant")
                ->setParameter('montant', $data->montant)
            ;
        }

        if(isset($data->moyen) && TypeVariable::is_not_null($data->moyen) && $data->moyen){
            $query = $query
                ->andWhere("f.moyen = :moyen")
                ->setParameter('moyen', $data->moyen)
            ;
        }

        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $fundsApeal = $this->fundsApealRepository->findBy($data->categorie);
            if($owner){
                $query = $query
                    ->join('f.fundsApeal', 'fa')
                    ->andWhere('fa.type = :type')
                    ->setParameter('type', $data->categorie)
                ;
            }
        }
        
        if(isset($data->date) && TypeVariable::is_not_null($data->date) && $data->date){
            $date = new \DateTime($this->type->trim($data->date));
            $query = $query
                ->andWhere('f.date = :date')
                ->setParameter('date', $date)
            ;
        }
        
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('f.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('f.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('f.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(f.code) LIKE :code')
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
    * @return FundsPayment[] Returns an array of FundsPayment objects
    */
    public function treasuryFilter($data, $treasury, $agency)
    {
        $query = $this->agency($agency);
        
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('f.treasury','t')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('f.treasury','t')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('f.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $this->type->trim($data->max))
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('f.date <= :dateF')
                ->setParameter('dateF', $this->type->trim($data->max))
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($data->create);
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $this->type->trim($data->max))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('f.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("f.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(f.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('f.date', $this->type->trim($data->ordre))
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
    * @return float Returns an number of FundsPayment objects
    */
    public function findBoardTreasury($dateDeb, $dateFin, $treasury, $agency, $operation, $type)
    {
        if ($operation === 'SUM') {
            $query = $this->agency($agency)->select('SUM(f.montant) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(f.uuid)');
        }
        if(isset($treasury) && $treasury ){
            $query = $query
                ->join('f.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury->getId())
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('f.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query
            ->leftJoin('f.fundsApeal', 'fa')
            ->andWhere('fa.type = :type')
            ->setParameter('type', FundsApeal::TYPE[$type])
        ;

        $query = $query
            ->andWhere('f.etat = :etat')
            ->setParameter('etat', FundsPayment::ETAT['VALIDE'])
        ;

        return (float)$query->getQuery()->getSingleScalarResult();
    }


    /**
    * @return float Returns an number of FundsPayment objects
    */
    public function findBySumWithoutDay($agency, $treasury, $type)
    {
        $query = $this->agency($agency)->select('SUM(f.montant) as montant');
        $query = $query
            ->andWhere('f.treasury = :treasury')
            ->setParameter('treasury', $treasury)
        ;

        $query = $query
            ->leftJoin('f.fundsApeal', 'fa')
            ->andWhere('fa.type = :type')
            ->setParameter('type', FundsApeal::TYPE[$type])
        ;
        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('f')
                ->andWhere('f.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('m');
    }
}
