<?php

namespace App\Repository\Budget;

use App\Entity\Admin\Agency;
use App\Utils\TypeVariable;
use App\Entity\Budget\Budget;
use App\Entity\Trustee\Trustee;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Budget>
 *
 * @method Budget|null find($id, $lockMode = null, $lockVersion = null)
 * @method Budget|null findOneBy(array $criteria, array $orderBy = null)
 * @method Budget[] findAll()
 * @method Budget[] findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BudgetRepository extends ServiceEntityRepository
{
     /** @var TypeVariable $type */
     private $type;
     public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Budget::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Budget $entity, bool $flush = true): void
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
    public function remove(Budget $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

     /**
     * @param object $data
     * @param Agency $agency
     * @return Budget[]
     */
    public function findFilter(object $data, Agency $agency)
    {

        $query = $this->agency($agency);

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('b.trustee', 't')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }

        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('b.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('b.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('b.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("b.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(b.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }

        if(isset($data->annee) && TypeVariable::is_not_null($data->annee) && $data->annee){
            $query = $query
                ->andWhere("b.anneeEx = :annee")
                ->setParameter('annee', $data->annee)
            ;
        }

        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('LOWER(b.etat) LIKE :etat')
                ->setParameter('etat', '%'.$this->type->trim($data->etat).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('b.id', $data->ordre)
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
     * Compter ou faire la somme du nombre de maison ou le montant de vente
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $type
     * @param string|null $etat
     * @param string|null $budget
     * @return integer
     */
     

    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, $trustee = null, $annee = null)
    {
          
        $query = $this->agency($agency);

        if(isset($dateDeb) && TypeVariable::is_not_null($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('b.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
                ->andWhere('b.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        
        if(isset($trustee) && $trustee !== null) {
            $query = $query
                ->join('b.trustee', 't')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($trustee).'%')
            ;
        }

        if(isset($annee) && $annee !== null){
            $query = $query
                ->andWhere('b.anneeEx =:annee')
                ->setParameter('annee', $annee)
            ;
        }
        $resultat = [];
        $valide = 0;
        $charges = 0;
        $encaisse = 0;
        foreach($query->getQuery()->getResult() as $row){            
            $valide += $row->getValide();
            $charges += $row->getCharges();
            if(count($row->getFundsApeals()) > 0) {
                foreach($row->getFundsApeals() as $fund) {
                    $encaisse += $fund->getPayer();                   
                }
            }

        }
        $resultat['valide']=$valide;
        $resultat['charges']=$charges;
        $resultat['encaisse']=$encaisse;
        return $resultat;
    }
    
      /**
     * Liste des depenses liés a la ligne budgétaire en fonction de la date debut et fin/ a la periode du mandat du syndic
     * 
     * @param object $data
     * @param Agency $agency
     * @return Budget[]
     */
    public function findEtatBugetaire(Budget $budget,$data = null)
    {

        $mandats = $budget->getTrustee() ?  $budget->getTrustee()->getMandates() : null;
        $mandatAnneeEx = null;
        foreach ($mandats as $mandat) {
            if ($mandat->getAnneeEx() === $budget->getAnneeEx()) {
                $mandatAnneeEx = $mandat;
                break; 
            }
        }

        $mandat = $mandatAnneeEx;
        $anneeEx = $budget->getAnneeEx(); 
        $query = $this->createQueryBuilder('b');  
        $query = $query        
            ->join('b.optionBudgets','op' )
            ->leftJoin('op.typeLoad','t' )
            ->leftJoin('op.spents','sp')
            ->leftJoin('op.invoiceCos','iv' )
            ->andWhere('b.anneeEx = :anneeEx')
            ->andWhere('op.budget = :budget')
            ->andWhere('(iv.etat = :etatI OR sp.etat = :etatS)')
			->setParameter('etatI', 'VALIDE')
			->setParameter('etatS', 'VALIDE')
			->setParameter('anneeEx', $anneeEx)
            ->setParameter('budget', $budget);
            
            if(isset($data->dateD) && $data->dateF){
                $dateDbt = new \Datetime($data->dateD);
                $dateFin = new \Datetime($data->dateF);

                $query = $query
                    ->andWhere('sp.date BETWEEN :dateDbtM AND :dateFinM')			
                    ->setParameter('dateDbtM', $dateDbt)
                    ->setParameter('dateFinM', $dateFin)	
			    ;
            }else {
                $dateDbt = $mandat ? $mandat->getDateD() : null;
                $dateFin=  $mandat ? $mandat->getDateF() : null;
                $query = $query
                    ->andWhere('sp.date BETWEEN :dateDbtM AND :dateFinM')			
                    ->setParameter('dateDbtM', $dateDbt)
                    ->setParameter('dateFinM', $dateFin)	
              ;
            }
            if(isset($data->name) && $data->name !== null){
                $query = $query
                    ->join('t.loadCategory', 'load')
                    ->andWhere('LOWER(load.libelle) LIKE :nom')
                    ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
                ;
            }    
        return $query->getQuery()->getResult();
    }

        /**
     * @param object $data
     * @param Agency $agency
     * @return LoadCategory[]
     */
    public function findEtatFinancier(Budget $budget,$data)
    {
        $mandats = $budget->getTrustee() ?  $budget->getTrustee()->getMandates(): null;
        $mandatAnneeEx = null;
        foreach ($mandats as $mandat) {
            if ($mandat->getAnneeEx() === $budget->getAnneeEx()) {
                $mandatAnneeEx = $mandat;
                break; 
            }
        }

        $mandat = $mandatAnneeEx;
                
        $anneeEx = $budget->getAnneeEx(); 
        $query = $this->createQueryBuilder('b');  
        
        $query = $query        
            ->join('b.optionBudgets','op' )
            ->join('op.typeLoad','t' )
            ->join('op.invoiceCos','iv' )
            ->andWhere('b.anneeEx = :anneeEx')
            ->andWhere('op.budget = :budget')
            ->andWhere('iv.etat =:etat')
			->setParameter('etat', 'VALIDE')
			->setParameter('anneeEx', $anneeEx)
            ->setParameter('budget', $budget);
            
            if(isset($data->dateD) && $data->dateF){
                $dateDbt = new \Datetime($data->dateD);
                $dateFin = new \Datetime($data->dateF);

                $query = $query
                    ->andWhere('iv.date BETWEEN :dateDbtM AND :dateFinM')			
                    ->setParameter('dateDbtM', $dateDbt)
                    ->setParameter('dateFinM', $dateFin)	
			    ;
            }else {
                $dateDbt = $mandat ? $mandat->getDateD() : null;
                $dateFin=  $mandat ? $mandat->getDateF() : null;
                $query = $query
                    ->andWhere('iv.date BETWEEN :dateDbtM AND :dateFinM')			
                    ->setParameter('dateDbtM', $dateDbt)
                    ->setParameter('dateFinM', $dateFin)	
            ;
            }
            if(isset($data->name) && $data->name !== null){
                $query = $query
                    ->join('t.loadCategory', 'load')
                    ->andWhere('LOWER(load.libelle) LIKE :nom')
                    ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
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
            return $this->createQueryBuilder('b')
                ->andWhere('b.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('b');
    }

}
