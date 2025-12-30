<?php

namespace App\Repository\Budget;

use App\Entity\Admin\Agency;
use App\Utils\TypeVariable;
use App\Entity\Budget\Budget;
use App\Entity\Budget\OptionBudget;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OptionBudget>
 *
 * @method OptionBudget|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionBudget|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionBudget[]    findAll()
 * @method OptionBudget[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionBudgetRepository extends ServiceEntityRepository
{
     /** @var TypeVariable $type */
     private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, OptionBudget::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(OptionBudget $entity, bool $flush = true): void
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
    public function remove(OptionBudget $entity, bool $flush = true): void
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
    public function findTotalBudgetCategory($loadCategory, Budget $budget)
    { 
        $query = $this->createQueryBuilder('op');
        $query = $query            
            ->join('op.budget', 'b')
            ->join('op.typeLoad', 't')
            ->join('t.loadCategory', 'l')
            ->andWhere('op.budget = :budget')
            ->andWhere('b.etat = :etat')
            ->andWhere('t.loadCategory = :loadCategory')
            ->setParameter('loadCategory', $loadCategory)
            ->setParameter('budget', $budget)
            ->setParameter('etat', 'VALIDE');

        $datas = $query->getQuery()->getResult();
        $total = 0;
        foreach ($datas as $item) {
            $total += $item->getMontantV();
        }        
        return $total;
    }


     /**
     * @param object $data
     * @param Agency $agency
     */
    public function findTotalChargesCategory($loadCategory, Budget $budget)
    { 
        $query = $this->createQueryBuilder('op');
        $query = $query            
            ->join('op.budget', 'b')
            ->join('op.typeLoad', 't')
            ->join('t.loadCategory', 'l')
            ->andWhere('op.budget = :budget')
            ->andWhere('b.etat = :etat')
            ->andWhere('t.loadCategory = :loadCategory')
            ->setParameter('loadCategory', $loadCategory)
            ->setParameter('etat', 'VALIDE')
            ->setParameter('budget', $budget);

        $datas = $query->getQuery()->getResult();
        $total = 0;
        foreach ($datas as $item) {
            $total += $item->getCharges();
        }        
        return $total;
    }

     /**
     * @param object $data
     * @param Agency $agency
     */
    public function findTotalRestantCategory($loadCategory, Budget $budget)
    { 
        $total = 0;
        if($budget->getEtat() === BUDGET::ETAT['CLOTURE']) {
            $query = $this->createQueryBuilder('op');
            $query = $query            
                ->join('op.budget', 'b')
                ->join('op.typeLoad', 't')
                ->join('t.loadCategory', 'l')
                ->andWhere('op.budget = :budget')
                ->andWhere('t.loadCategory = :loadCategory')
                ->setParameter('loadCategory', $loadCategory)            
                ->setParameter('budget', $budget);
    
            $datas = $query->getQuery()->getResult();
            $total1 = 0;
            $total2 = 0;
            foreach ($datas as $item) {
                $total1 += $item->getMontantV();
                $total2 += $item->getCharges();
            } 
            return $total1 - $total2;
        }
        return $total;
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
                ->setParameter('agency', $agency);
        }
        return $this->createQueryBuilder('b');
    }
}
