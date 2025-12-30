<?php

namespace App\Repository\Budget;

use App\Entity\Budget\Budget;
use App\Entity\Budget\TypeLoad;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeLoad>
 *
 * @method TypeLoad|null find($id, $lockMode = null, $lockVersion = null)
 * @method TypeLoad|null findOneBy(array $criteria, array $orderBy = null)
 * @method TypeLoad[]    findAll()
 * @method TypeLoad[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TypeLoadRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
      private $type;
      public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
         $this->type = $type;
        parent::__construct($registry, TypeLoad::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(TypeLoad $entity, bool $flush = true): void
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
    public function remove(TypeLoad $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

      /**
     * @param object $data
     * @param Agency $agency
     */
    public function findFilter(object $data, Agency $agency)
    {

        $query = $this->agency($agency);

        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('LOWER(t.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$this->type->trim($data->autre).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('t.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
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

        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('t.id', $data->ordre)
            ;
        }

        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('t.loadCategory', 'ca')
                ->andWhere('LOWER(ca.libelle) LIKE :libelle')
                ->setParameter('libelle', '%'.$this->type->trim($data->name).'%')
            ;
        }       
        return $query->getQuery()->getResult();
    }

     /**
     * @param object $data
     * @param Agency $agency
     * @return TypeLoad[]
     */
    public function findLigneBudgetaire($trustee, Agency $agency, $anneeEx =null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->addSelect('op.uuid as optUuid')
            ->join('t.optionBudgets','op' )
            ->join('op.budget','b' )
            ->andWhere("b.trustee = :trustee")
            ->andWhere("b.anneeEx = :anneeEx")
            ->setParameter('trustee', $trustee)
            ->andWhere("b.statut = :statut")
            ->setParameter('statut', 'ACTIF')
            ->setParameter('anneeEx', $anneeEx)
        ;
        return $query->getQuery()->getResult();
    }


    public function findFilterEtat(object $data, Budget $budget)
    { 
        $query = $this->createQueryBuilder('t');

        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type ==='ETAT_BUDGETAIRE'){
            $query = $query
            ->join('t.spents', 'sp')
            ->join('t.optionBudgets','op' )
            ->andWhere('op.budget = :budget')
            ->setParameter('budget', $budget);
        } 
        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type ==='FINANCE'){
            $query = $query
            ->join('t.invoiceCos', 'iv')
            ->join('t.optionBudgets','op' )
            ->andWhere('op.budget = :budget')
            ->andWhere('iv.etat =:etat')
			->setParameter('etat', 'VALIDE')
            ->setParameter('budget', $budget);
        } 
        
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('iv.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('iv.dateF <= :dateF')
                ->setParameter('dateF', $dateF)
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
            return $this->createQueryBuilder('t')
                ->andWhere('t.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('t');
    }
}
