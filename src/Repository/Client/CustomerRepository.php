<?php

namespace App\Repository\Client;

use App\Entity\Client\Owner;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Customer;
use App\Entity\Client\InvoiceFolder;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use PhpParser\Node\Stmt\Return_;

/**
 * @method Customer|null find($id, $lockMode = null, $lockVersion = null)
 * @method Customer|null findOneBy(array $criteria, array $orderBy = null)
 * @method Customer[]    findAll()
 * @method Customer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CustomerRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Customer::class);
        $this->type = $type;
    }

    /**
     * @param Agency|null $agency
     * @return Customer[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        $query = $query->orderBy('c.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

         /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return Customer[]
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat)
    {
        $query = $this->agency($agency);
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->join('c.folders', 'f')
                ->andWhere('f.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat): int
    {
        $query = $this->agency($agency);
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->join('c.folders', 'f')
                ->andWhere('f.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        return count($query->getQuery()->getResult());
    }
    
    /**
     * @param object $data
     * @param Agency $agency
     * @return Customer[]
     */
    public function findFilter(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('c.createBy', 'u')
            ->leftJoin('c.folders', 'fo')
            ->leftJoin('fo.houses', 'h')
            ->leftJoin('fo.charge', 'ch')
            ->leftJoin('h.lot', 'lo')
            ->leftJoin('h.home', 'ho')
            ->leftJoin('ho.promotion', 'pro')
            ->leftJoin('lo.islet', 'is')
            ->leftJoin('is.subdivision', 'sub')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(c.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (
            (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) ||
            (isset($data->libelle) && TypeVariable::is_not_null($data->libelle) && $data->libelle) 
        ) {
            $query = $query
                ->andWhere('u.id = :userId OR ch.id = :chargeId')
                ->setParameter('userId', $data->user)
                ->setParameter('chargeId', $data->libelle);
        }
        if (isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre) {
            $query = $query
                ->andWhere('pro.id = :proId')
                ->setParameter('proId', $data->autre);
        }
        if (isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien) {
            $query = $query
                ->andWhere('sub.id = :subId')
                ->setParameter('subId', $data->bien);
        }

        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("c.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(c.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(c.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('c.nom', $this->type->trim($data->ordre))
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
     * @param object $data
     * @param Agency $agency
     * @return Customer[]
     */
    public function findAllCustomerByPromotion($promotion, $agency)
    {
        $query = $this->agency($agency);
        if(isset($promotion) && TypeVariable::is_not_null($promotion) && $promotion){
            $query = $query
                ->leftJoin('c.folders', 'f')
                ->join('f.houses', 'h')
                ->join('h.home', 'ho')
                ->join('ho.promotion', 'p')
                ->andWhere('p.id = :promotion')
                ->setParameter('promotion', $promotion->getId())
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Customer[]
     */
    public function findAllCustomerBySubdivision($subdivision, $agency)
    {
        $query = $this->agency($agency);
        if(isset($subdivision) && TypeVariable::is_not_null($subdivision) && $subdivision){
            $query = $query
                ->leftJoin('c.folders', 'f')
                ->join('f.houses', 'h')
                ->join('h.lot', 'l')
                ->join('l.islet', 'i')
                ->join('i.subdivision', 's')
                ->andWhere('s.id = :subdivision')
                ->setParameter('subdivision', $subdivision->getId())
            ;
        }
        return $query->getQuery()->getResult();
    }

    public function findAllCustomerImpaye($agency){

        $query = $this->agency($agency);
        $query->join('c.folders', 'f')
            ->join('f.invoice', 'i')
            ->andWhere('i.etat = :etat')
            ->setParameter('etat', InvoiceFolder::ETAT['IMPAYE']);

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('c')
                ->andWhere('c.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('c');
    }
}