<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use Doctrine\ORM\ORMException;
use App\Entity\Client\Ressource;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Ressource>
 *
 * @method Ressource|null find($id, $lockMode = null, $lockVersion = null)
 * @method Ressource|null findOneBy(array $criteria, array $orderBy = null)
 * @method Ressource[]    findAll()
 * @method Ressource[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RessourceRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Ressource::class);
    }

    /**
     * Filtre des ressources Par locative
     * @param object $data
     * @param Agency|null $agency
     * @return Ressource[]
     */
    public function findByRental($agency, $rental)
    {
        $query = $this->agency($agency);
        if(isset($rental) && TypeVariable::is_not_null($rental) && $rental){
            $query = $query
                ->join('r.pieces', 'p')
                ->join('p.piece', 're')
                ->join('re.rental', 'ren')
                ->andWhere('ren.id = :uuid')
                ->setParameter('uuid', $rental->getId())
            ;
        }
        $query = $query->orderBy('r.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * Filtre des ressources
     * @param object $data
     * @param Agency|null $agency
     * @return Ressource[]
     */
    public function findFilter(object $data, $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('r.sousFamille', 's')
            ->join('s.famille', 'f')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(r.libelle) LIKE :Onom')
                ->setParameter('Onom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('f.id = :famille')
                ->setParameter('famille', $data->autre)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('s.id = :bien')
                ->setParameter('bien', $data->bien)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('r.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("r.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(r.codeGestion LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('LOWER(r.etat) = :etat')
                ->setParameter('etat', $this->type->trim($data->etat))
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(r.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('r.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("r.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if (isset($data->exercice) && TypeVariable::is_not_null($data->exercice) && $data->exercice) {
            // Convertir l'année en une plage de dates (du 1er janvier au 31 décembre)
            $start = new \DateTime($data->exercice . '-01-01');
            $end = new \DateTime($data->exercice . '-12-31');
        
            $query = $query
                ->andWhere('r.createdAt >= :start')
                ->andWhere('r.createdAt <= :end')
                ->setParameter('start', $start)
                ->setParameter('end', $end)
            ;
        }

        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query->orderBy('r.createdAt', $this->type->trim($data->ordre));
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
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
            return $this->createQueryBuilder('r')
                ->andWhere('r.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('r');
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Ressource $entity, bool $flush = true): void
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
    public function remove(Ressource $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Ressource[] Returns an array of Ressource objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('r.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Ressource
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
