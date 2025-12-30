<?php

namespace App\Repository\Client;

use App\Entity\Client\Lot;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Subdivision;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Lot|null find($id, $lockMode = null, $lockVersion = null)
 * @method Lot|null findOneBy(array $criteria, array $orderBy = null)
 * @method Lot[]    findAll()
 * @method Lot[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LotRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Lot::class);
    }

        /**
     * Compter ou faire la somme du nombre de lot ou le montant de vente
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $type
     * @param string|null $etat
     * @param string|null $lotissement
     * @return Lot[]
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $type, ?string $etat, $data)
    {
        $query = $this->agency($agency);
        // if (isset($type) && TypeVariable::is_not_null($type) && $type === 'COUNT') {
        //     $query = $this->agency($agency)->select('COUNT(l.uuid)');
        // }
        // if (isset($type) && TypeVariable::is_not_null($type) && $type === 'SUM') {
        //     $query = $this->agency($agency)->select('SUM(l.montant) as montant');
        // }
        $query = $query
            ->join('l.islet', 'is')
            ->join('is.subdivision', 's')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('s.id = :subdivisionId')
                ->setParameter('subdivisionId', $data->name);
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('l.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('l.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->andWhere('l.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if(isset($lotissement) && TypeVariable::is_not_null($lotissement) && $lotissement){
            $query = $query
                ->andWhere('LOWER(S.nom) LIKE :nom')
                ->setParameter('nom', '%'.$lotissement.'%')
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * Compter ou faire la somme du nombre de lot ou le montant de vente
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $type
     * @param string|null $etat
     * @param string|null $lotissement
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $type, ?string $etat, $data)
    {
        if (isset($type) && TypeVariable::is_not_null($type) && $type === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(l.uuid)');
        }
        if (isset($type) && TypeVariable::is_not_null($type) && $type === 'SUM') {
            $query = $this->agency($agency)->select('SUM(l.montant) as montant');
        }
        $query = $query
            ->join('l.islet', 'is')
            ->join('is.subdivision', 's')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('s.id = :subdivisionId')
                ->setParameter('subdivisionId', $data->name);
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('l.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('l.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->andWhere('l.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        if(isset($lotissement) && TypeVariable::is_not_null($lotissement) && $lotissement){
            $query = $query
                ->andWhere('LOWER(S.nom) LIKE :nom')
                ->setParameter('nom', '%'.$lotissement.'%')
            ;
        }
        return (int)$query->getQuery()->getSingleScalarResult() ;
    }

    /**
     * Recuperer un lot en fonction de son numero et du lotissement
     * @param string $numero
     * @param string $subdivision
     * @param Agency $agency
     * @return Lot
     */
    public function findNumeroExiste(string $numero, string $subdivision, Agency $agency)
    {
        $query = $this->agency($agency);
        return $query = $query
            ->join('l.islet', 'i')
            ->join('i.subdivision', 's')
            ->andWhere('s.id = :uuid')
            ->setParameter('uuid', $subdivision)
            ->andWhere('l.numero = :numero')
            ->setParameter('numero', $numero)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * Filter les lots
     * @param object $data
     * @param string|null $subdivision
     * @param Agency|null $agency
     * @return Lot[]
     */
    public function findFilter(object $data, ?string $subdivision, ?Agency $agency)
    {
        $query = $this->agency($agency);
        if(isset($subdivision) && TypeVariable::is_not_null($subdivision) && $subdivision){
            $query = $query
                ->join('l.islet', 'i')
                ->join('i.subdivision', 's')
                ->andWhere('s.id = :uuid')
                ->setParameter('uuid', $subdivision)
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('l.islet', 'i')
                ->join('i.subdivision', 's')
                ->andWhere('LOWER(s.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user){
            $query = $query
                ->join('l.createBy', 'u')
                ->andWhere('LOWER(u.nom) LIKE :username OR LOWER(u.prenom) LIKE :username')
                ->setParameter('username', '%'.$this->type->trim($data->user).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('l.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('l.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("l.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('LOWER(l.numero) LIKE :numero')
                ->setParameter('numero', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(l.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(l.etat) = :etat')
                ->setParameter('etat', Lot::ETAT[$this->type->trim($data->etat)])
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $etat = $data->categorie === 'true' ? true : false;
            $query = $query
                ->andWhere('LOWER(l.espace) = :espace')
                ->setParameter('espace', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('l.numero', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('l.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("l.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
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
     * Liste des lot par lotissement
     * @param Agency $agency
     * @param string|null $subdivision
     * @return Lot[]
     */
    public function findLotByIlot(Agency $agency, ?Subdivision $subdivision) {        
        $query = $this->agency($agency);
        if(isset($subdivision) && TypeVariable::is_not_null($subdivision) && $subdivision){
            $query = $query
                ->join('l.islet', 'i')
                ->join('i.subdivision', 's')
                ->andWhere('s.id = :uuid')
                ->setParameter('uuid', $subdivision)
                ->orderBy('i.id', 'DESC')
                ->setMaxResults(100)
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
            return $this->createQueryBuilder('l')
                ->andWhere('l.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('l');
    }

    // /**
    //  * @return Lot[] Returns an array of Lot objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('l.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Lot
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}