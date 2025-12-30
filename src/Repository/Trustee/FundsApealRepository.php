<?php

namespace App\Repository\Trustee;

use App\Entity\Trustee\FundsApeal;
use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Repository\Client\OwnerRepository;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FundsApeal>
 *
 * @method FundsApeal|null find($id, $lockMode = null, $lockVersion = null)
 * @method FundsApeal|null findOneBy(array $criteria, array $orderBy = null)
 * @method FundsApeal[]    findAll()
 * @method FundsApeal[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FundsApealRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    private $ownerRepository;
    public function __construct(ManagerRegistry $registry, TypeVariable $type, OwnerRepository $ownerRepository)
    {
        parent::__construct($registry, FundsApeal::class);
        $this->type = $type;
        $this->ownerRepository = $ownerRepository;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(FundsApeal $entity, bool $flush = true): void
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
    public function remove(FundsApeal $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
    * @return FundsApeal[] Returns an array of Mandate objects
    */
    public function findFilter($data, $agency, $trustee=null, $owner = null)
    {
        $query = $this->agency($agency);
        if($trustee){
            $query = $query
                ->join('f.trustee', 'tr')
                ->andWhere('tr.id = :id')
                ->setParameter('id', $trustee->getId())
            ;
        }
     
        if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && $data->uuid !== $data->syndic){
            $owner = $this->ownerRepository->findOneByUuid($data->uuid);
            if($owner){
                $query = $query
                    ->join('f.owner', 'o')
                    ->andWhere('o.id = :id')
                    ->setParameter('id', $owner->getId())
                ;
            }
        } 

        if(isset($owner) && TypeVariable::is_not_null($owner)){
            $query = $query
                    ->join('f.owner', 'o')
                    ->andWhere('o.id = :id')
                    ->setParameter('id', $owner->getId())
                ;
        } 

        if(isset($data->name) && TypeVariable::is_not_null($data->name)){
            $query = $query
                ->andWhere('LOWER(f.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('tfcreateBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }

        if(isset($data->etat) && TypeVariable::is_not_null($data->etat)){
            $query = $query
                ->andWhere('f.etat = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie)){
            $query = $query
                ->andWhere("f.type = :type")
                ->setParameter('type', $data->categorie)
            ;
        }


        if(isset($data->periode) && TypeVariable::is_not_null($data->periode)){
            $query = $query
                ->andWhere('LOWER(f.periode) LIKE :periode')
                ->setParameter('periode', '%'.$this->type->trim($data->periode).'%')
            ;
        }
        
        if(isset($data->annee) && TypeVariable::is_not_null($data->annee)){
            $query = $query
                ->andWhere("f.annee = :annee")
                ->setParameter('annee', $data->annee)
            ;
        } 

        if(isset($data->montant) && TypeVariable::is_not_null($data->montant)){
            $query = $query
                ->andWhere("f.montant = :montant")
                ->setParameter('montant', $data->montant)
            ;
        }

        if(isset($data->payer) && TypeVariable::is_not_null($data->payer)){
            $query = $query
                ->andWhere("f.payer = :payer")
                ->setParameter('payer', $data->payer)
            ;
        }

        if(isset($data->reste) && TypeVariable::is_not_null($data->reste)){
            $query = $query
                ->andWhere("f.reste = :reste")
                ->setParameter('reste', $data->reste)
            ;
        }
        
        if(isset($data->delai) && TypeVariable::is_not_null($data->delai)){
            $delai = new \DateTime($this->type->trim($data->delai));
            $query = $query
                ->andWhere('f.delai = :delai')
                ->setParameter('delai', $delai)
            ;
        }
        
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD)){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('f.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF)){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('f.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create)){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code)){
            $query = $query
                ->andWhere('f.annee = :code')
                ->setParameter('code', $data->code)
                /* ->andWhere('LOWER(f.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%') */
            ;
        }
        
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        } 

        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('f.id', $this->type->trim($data->ordre))
            ;
        } else {
            $query = $query
                ->orderBy('f.id', 'DESC')
            ;
        }

        $funds = $query->getQuery()->getResult();
        
        if(!isset($data->etat) || !TypeVariable::is_not_null($data->etat)){
            $result = $this->hook($funds);
        }
        else {
            $result = $funds;
        }

        return $result;
    }

    /**
     * Filtrer les appels de charges en attente
     * @return array
     */
    public function hook($fundsApeals)
    {
        $funds = [];
        foreach ($fundsApeals as $k => $v) {
            $funds[] = $fundsApeals[$k];
            // if($fundsApeals[$k]->getEtat() !== 'ATTENTE') $funds[] = $fundsApeals[$k];
        }
        return $funds;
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
        return $this->createQueryBuilder('f');
    }
}
