<?php

namespace App\Repository\Billing;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Customer;
use App\Entity\Client\Treasury;
use App\Entity\Billing\Transaction;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Transaction>
 *
 * @method Transaction|null find($id, $lockMode = null, $lockVersion = null)
 * @method Transaction|null findOneBy(array $criteria, array $orderBy = null)
 * @method Transaction[]    findAll()
 * @method Transaction[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TransactionRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Transaction::class);
    }

    /**
     * Filtre des transactions
     * @param object $data
     * @param Treasury|null $treasury
     * @param Agency|null $agency
     * @return Transaction[]
     */
    public function findFilter(object $data, ?Treasury $treasury, ?Agency $agency)
    {
        $query = $this->agency($agency);
        
        if(isset($treasury) && $treasury){
            $query = $query
                ->join('t.invoices','i')
                ->join('i.payments','p')
                ->andWhere('p.treasury = :treasury')
                ->setParameter('treasury', $treasury)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(t.reference) LIKE :reference')
                ->setParameter('reference', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('t.type = :type')
                ->setParameter('type', Transaction::TYPE[$data->categorie])
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('t.etat = :etat')
                ->setParameter('etat', Transaction::TYPE[$data->etat])
            ;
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
                ->orderBy('t.createdAt', $this->type->trim($data->ordre))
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
     * Liste des transactions dont le reference existe et en fonction du statut
     * @param string $status
     * @param string $reverse
     * @return Transaction[]
     */
    public function findByRefStatut(string $status, string $reverse)
    {
        $query = $this->createQueryBuilder('t');
        $query = $query
            ->andWhere('t.reference IS NOT NULL')
            ->andWhere('t.status = :statut')
            ->andWhere('t.reverse = :reverse')
            ->setParameters([
                'statut' => $status,
                'reverse' => $reverse
            ])
        ;
        return $query->getQuery()->getResult();
    }

    /**
     * Liste des transactioons par locataire et statut
     * @param Tenant|null $tenant
     * @param string|null $status
     * @return void
     */
    public function findTransactionsBy(?Tenant $tenant, ?Customer $customer, ?Agency $agency, ?string $status) 
    {
        $query = $this->createQueryBuilder('transaction');

        if (isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant) {
            $query = $query
                ->join('transaction.invoices', 'invoice')
                ->join('invoice.contract', 'contract')
                ->join('contract.tenant', 'tenant')
                ->where('tenant = :tenant')
                ->setParameter('tenant', $tenant)
            ;
        }

        if (isset($customer) && TypeVariable::is_not_null($customer) && $customer) {
            $query = $query
                ->join('transaction.invoiceFolders', 'invoice')
                ->join('invoice.folder', 'folder')
                ->join('folder.customer', 'customer')
                ->where('customer = :customer')
                ->setParameter('customer', $customer)
            ;
        }

        if (isset($status) && TypeVariable::is_not_null($status) && $status) {
            $query = $query
                ->andWhere('transaction.status = :status')
                ->setParameter('status', $status)
            ;
        }

        return $query->getQuery()->getResult();
    }

    public function agency(Agency $agency)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Transaction $entity, bool $flush = true): void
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
    public function remove(Transaction $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }
    
    /**
     * @param Agency $agency
     * @param string|null $dateD
     * @param string|null $dateF
     * @return Transaction[]
     */
    public function findFilterTransaction(Agency $agency, ?string $dateD, ?string $dateF)
    {
        $query = $this->createQueryBuilder('t');
        $query = $query
            ->andWhere('t.type <> :type AND t.type <> :type2')
            ->setParameters([
                'type' => Transaction::TYPE["PAYMENT_BILL"],
                'type2' => Transaction::TYPE["DISBURSEMENT"]
            ])
        ;
        if(isset($agency) && $agency) {
            $query = $query
                ->join('t.agency', 'a')
                ->andWhere('a.id = :idA')
                ->setParameter('idA', $agency)
            ;
        }
        if(isset($dateD) && TypeVariable::is_not_null($dateD) && $dateD){
            $dateD = new \DateTime($this->type->trim($dateD));
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($dateF) && $dateF){
            $dateF = new \DateTime($this->type->trim($dateF));
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        $query = $query
            ->andWhere('t.reference IS NOT NULL')
        ;
        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return Transaction[] Returns an array of Transaction objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('t.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Transaction
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
