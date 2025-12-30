<?php

namespace App\Repository\Trustee;

use App\Entity\Admin\Agency;
use App\Entity\Trustee\Trustee;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trustee>
 *
 * @method Trustee|null find($id, $lockMode = null, $lockVersion = null)
 * @method Trustee|null findOneBy(array $criteria, array $orderBy = null)
 * @method Trustee[]    findAll()
 * @method Trustee[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TrusteeRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Trustee::class);
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Trustee $entity, bool $flush = true): void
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
    public function remove(Trustee $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return Trustee[]
     */
    public function findFilter(object $data, Agency $agency)
    {
        $query = $this->agency($agency);
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%' . $this->type->trim($data->name) . '%');
        }

        if (isset($data->ville) && TypeVariable::is_not_null($data->ville) && $data->ville) {
            $query = $query
                ->andWhere("t.ville = :ville")
                ->setParameter('ville', $data->ville);
        }

        if (isset($data->commune) && TypeVariable::is_not_null($data->commune) && $data->commune) {
            $query = $query
                ->andWhere("t.commune = :commune")
                ->setParameter('commune', $data->commune);
        }

        if (isset($data->quartier) && TypeVariable::is_not_null($data->quartier) && $data->quartier) {
            $query = $query
                ->andWhere("t.quartier = :quartier")
                ->setParameter('quartier', $data->quartier);
        }


        // if (isset($data->prSyndic) && TypeVariable::is_not_null($data->prSyndic) && $data->prSyndic) {
        //     $query = $query
        //         ->andWhere('LOWER(t.prSyndic) LIKE :prSyndic')
        //         ->setParameter('prSyndic', '%' . $this->type->trim($data->prSyndic) . '%');
        // }

        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateD);
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('t.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateF);
        }

        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("t.createdAt = :create")
                ->setParameter('create', $create);
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(t.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%');
        }

        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('t.nom', $this->type->trim($data->ordre));
        }

        if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0) {
            $query = $query
                ->setMaxResults($data->count);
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
    public function findCountBoard($data,Agency $agency)    
    {
        $dateD = $data->dateD ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-m-01'));
        $dateF = $data->dateF ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-m-t'));
        
        $query = $this->agency($agency);
        
        return count($query->getQuery()->getResult());
        
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('t.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('t.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->name) && $data->name !== null){
            $query = $query
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }

        if(isset($annee) && $annee !== null){
            $query = $query
                ->join('t.mandat', 'm')
                ->andWhere('m.anneeEx =:annee')
                ->setParameter('annee', $annee)
            ;
        }
        return count($query->getQuery()->getResult());
    }

    public function findEndTrustee(Agency $agency)    
    {
        $query = $this->agency($agency);
         $query   
         ->orderBy('t.id','DESC')
         ->setMaxResults(1);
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
                ->setParameter('agency', $agency);
        }
        return $this->createQueryBuilder('t');
    }
}
