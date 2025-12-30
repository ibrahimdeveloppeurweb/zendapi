<?php

namespace App\Repository\Provider;

use App\Entity\Provider\InvoiceCo;
use App\Entity\Admin\Agency;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InvoiceCo>
 *
 * @method InvoiceCo|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoiceCo|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoiceCo[]    findAll()
 * @method InvoiceCo[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoiceCoRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, InvoiceCo::class);
    }

    /**
     * @return InvoiceCo[] Returns an array of InvoiceCo objects
     */
    public function findFilter($data, $construction, $agency)
    {
        $query = $this->agency($agency);

        if ($construction) {
            $query = $query
                ->join('f.construction', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $construction->getId())
            ;
        }
        if (isset($data->provider) && TypeVariable::is_not_null($data->provider) && $data->provider) {
            $query = $query
                ->join('f.provider', 'provider')
                ->andWhere('provider.id = :pid')
                ->setParameter('pid', $data->provider)
            ;
        }
        if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic) {
            $query = $query
                ->join('f.trustee', 'trustee')
                ->andWhere('trustee.id = :pid')
                ->setParameter('pid', $data->syndic)
            ;
        }
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->join('f.construction', 'c')
                ->andWhere('LOWER(c.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->name) . '%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('f.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('f.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('f.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("f.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(f.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%')
            ;
        }
        if (isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie) {
            $query = $query
                ->andWhere('LOWER(f.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            $query = $query
                ->andWhere('LOWER(f.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if (isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min) {
            $query = $query
                ->andWhere('f.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if (isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max) {
            $query = $query
                ->andWhere("f.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('f.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {

            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('f.trustee', 'trustee1')
                    ->andWhere("trustee1 IS NULL");
            }else{
                $query = $query
                    ->join('f.trustee', 'trustee1');
            }
        }
        if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int) $data->count !== 0) {
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @return float
     */
    public function getTotal($data, $agency)
    {
        $query = $this->agency($agency);

        if (isset($data->provider) && TypeVariable::is_not_null($data->provider) && $data->provider) {
            $query = $query
                ->join('f.provider', 'provider')
                ->andWhere('provider.id = :pid')
                ->setParameter('pid', $data->provider)
            ;
        }
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner) && $data->owner) {
            $query = $query
                ->join('f.home', 'home')
                ->join('home.owner', 'owner')
                ->andWhere('owner.id = :oid')
                ->setParameter('oid', $data->owner)
            ;
        }
        if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic) {
            $query = $query
                ->join('f.trustee', 'trustee')
                ->andWhere('trustee.id = :pid')
                ->setParameter('pid', $data->syndic)
            ;
        }
        $query = $query
            ->join('f.payments', 'p')
            ->andWhere('p.etat = :etat')
            ->setParameter('etat','VALIDE');
        $query = $query->select('SUM(p.montant)');
        return (float)$query->getQuery()->getSingleScalarResult()??0;
        ;
    }

     /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return integer
     */
    public function findTotalBoardDefault(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, $trustee = null, $annee = null)
    {
          
        $query = $this->agency($agency);
        $query = $query             
            ->andWhere('f.etat = :etatI')          
            ->setParameter('etatI', 'VALIDE');
        
        if(isset($dateDeb) && TypeVariable::is_not_null($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('f.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $query = $query
                ->andWhere('f.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        
        if(isset($trustee) && $trustee !== null) {
            $query = $query
                ->join('f.trustee', 'tr')
                ->andWhere('LOWER(tr.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($trustee).'%')
            ;
        }

        if(isset($annee) && $annee !== null){
            $query = $query
                ->join('f.trustee', 'tr')
                ->join('tr.budget', 'b')
                ->andWhere('b.anneeEx =:annee')
                ->setParameter('annee', $annee)
            ;
        }
        $resultat = [];
        $total = 0;
        $paye = 0;
        $impaye = 0;
        if(count($query->getQuery()->getResult()) > 0) {
            foreach($query->getQuery()->getResult() as $row){  
                $total += $row->getMontant();
                $paye += $row->getMontantPaye();
                $impaye = $total - $paye;                   
            }
            $resultat['total']=$total;
            $resultat['paye']=$paye;
            $resultat['impaye']=$impaye;
        }
        return $resultat;
    }

    public function agency($agency)
    {
        return $query = $this->createQueryBuilder('f')
            ->andWhere('f.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(InvoiceCo $entity, bool $flush = true): void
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
    public function remove(InvoiceCo $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findList($data, $agency)
    {
        $query = $this->agency($agency);

        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {

            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('f.trustee', 'trustee')
                    ->andWhere("trustee IS NULL");
            }else{
                $query = $query
                    ->join('f.trustee', 'trustee');
            }
        }
        $query = $query
            ->setMaxResults(10)
            ->orderBy("f.id", "DESC")
        ;
        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return InvoiceCo[] Returns an array of InvoiceCo objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('i.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?InvoiceCo
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}