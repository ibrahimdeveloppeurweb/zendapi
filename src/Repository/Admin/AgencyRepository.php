<?php

namespace App\Repository\Admin;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Agency|null find($id, $lockMode = null, $lockVersion = null)
 * @method Agency|null findOneBy(array $criteria, array $orderBy = null)
 * @method Agency[]    findAll()
 * @method Agency[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AgencyRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Agency::class);
        $this->type = $type;
    }

    /**
     * Recupere les 10 dernieres agence crée en fonction de la dateD, de la dateF et de l'etat
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param string|null $etat
     * @return Agency[]
     */
    public function findArrayBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?string $etat)
    {
        $query = $this->createQueryBuilder('a');
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('a.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('a.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('a.etat = :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        return $query->orderBy('a.createdAt', 'DESC')->setMaxResults(10)->getQuery();
    }
    
    /**
     * Recupere le nombre d'agence en fonction de la dateD, de la dateF et de l'etat
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param string|null $etat
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?string $etat)
    {
        $query = $this->createQueryBuilder('a')->select('COUNT(a.uuid)');
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('a.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('a.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('a.etat <= :etat')
                ->setParameter('etat', $this->type->trim($etat))
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * Filtre des agences
     * @param object $data
     * @return Agency[]
     */
    public function findFilter(object $data)
    {
        $query = $this->createQueryBuilder('a');
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(a.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('a.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('a.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("a.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(a.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('a.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat && $data->etat !== 'PROSPECT'){
            $query = $query
                ->innerJoin('a.subscriptions', 's')
                ->andWhere('LOWER(a.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat && $data->etat === 'PROSPECT'){
            $query = $query
                ->leftJoin('a.subscriptions', 's')
                ->andWhere('LOWER(a.etat) = :etat')
                ->setParameter('etat', Agency::ETAT['INACTIF'])
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(a.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('a.createdAt', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }

    // /**
    //  * @return Agency[] Returns an array of Agency objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('a.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Agency
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
