<?php

namespace App\Repository\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Supply;
use App\Entity\Client\Treasury;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Supply|null find($id, $lockMode = null, $lockVersion = null)
 * @method Supply|null findOneBy(array $criteria, array $orderBy = null)
 * @method Supply[]    findAll()
 * @method Supply[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SupplyRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Supply::class);
    }
    
    /**
     * @return Supply[]
     */
    public function findValidation(Agency $agency, User $user, $data)
    {

        $query = $this->agency($agency);
        $query = $query
            ->andWhere('s.etat = :etat')
            ->setParameter('etat', Supply::ETAT['ATTENTE'])
        ;

        return $query->getQuery()->getResult();
    }

    /**
     * @return float Returns an number of Supply objects
     */
    public function findBySum($day, $agency, $treasury, $type)
    {
        $query = $this->agency($agency)->select('SUM(s.montant) as montant');
        if ($type === "ENTREE") {
            $query = $query
                ->join('s.recepteur', 'r')
                ->join('s.dayR', 'd')
                ->andWhere('r.id = :recp')
                ->andWhere('d.id = :uuid')
                ->setParameter('recp', $treasury->getId())
                ->setParameter('uuid', $day->getId());
        } elseif ($type === "SORTIE") {
            $query = $query
                ->join('s.emetteur', 'e')
                ->join('s.day', 'd')
                ->andWhere('e.id = :emet')
                ->andWhere('d.id = :uuid')
                ->setParameter('uuid', $day->getId())
                ->setParameter('emet', $treasury->getId());
        }

        $query = $query->andWhere('s.skipped = :skipped')
            ->setParameter('skipped', false);

        return (float)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * Somme ou nombre effectue dans une caisse ou non
      * @param \DateTime|null $dateDeb
      * @param \DateTime|null $dateFin
      * @param Treasury|null $treasury
      * @param Agency $agency
      * @param string $operation
      * @return float
      */
    public function findBoardTreasury(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Treasury $treasury, Agency $agency, string $operation)
    {
        if ($operation === 'SUM') {
            $query = $this->agency($agency)->select('SUM(s.montant) as montant');
        }
        if ($operation === 'COUNT') {
            $query = $this->agency($agency)->select('COUNT(s.uuid)');
        }
        if (isset($treasury) && $treasury) {
            $query = $query
                ->leftJoin('s.emetteur', 'e')
                ->leftJoin('s.recepteur', 'r')
                ->andWhere('e.id = :uuid OR r.id = :Ruuid')
                ->setParameter('uuid', $treasury->getId())
                ->setParameter('Ruuid', $treasury->getId());
        }
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateFin);
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
     * @return Supply[] Returns an array of Supply objects
     */
    public function findByDate($agency, $treasury, $dateDeb, $dateFin, $etat, $status)
    {
        $query = $this->agency($agency);
        if (isset($treasury,) && $treasury) {
            $query = $query
                ->join('s.emetteur', 'e')
                ->andWhere('e.id = :uuid')
                ->setParameter('uuid', $treasury->getId());
        }
        if (isset($etat) && $etat) {
            $query = $query
                ->andWhere('s.etat = :etat')
                ->setParameter('etat', $etat);
        }
        if (isset($status) && $status) {
            $query = $query
                ->andWhere('s.status <> :status')
                ->setParameter('status', $status);
        }
        if (isset($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateDeb);
        }
        if (isset($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateFin);
        }
        return $query->getQuery()->getResult();
    }

    /**
     * @return Supply[] Returns an array of Supply objects
     */
    public function findByEmetteurRecepteur($treasury, $agency)
    {
        $query = $this->agency($agency);

        if (isset($treasury) && $treasury) {
            $query = $query
                ->leftJoin('s.emetteur', 'e')
                ->leftJoin('s.recepteur', 'r')
                ->andWhere('e.id = :uuid OR r.id = :Ruuid')
                ->setParameter('uuid', $treasury->getId())
                ->setParameter('Ruuid', $treasury->getId());
        }
        return $query->getQuery()->getResult();
    }

    /**
     * @return Supply[] Returns an array of Supply objects
     */
    public function findFilter($data, $treasury, $agency)
    {
        $query = $this->agency($agency);

        if (isset($treasury) && $treasury) {
            $query = $query
                ->leftJoin('s.day', 'd')
                ->leftJoin('d.treasury', 't')
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $treasury);
        }
        if (isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name) {
            $query = $query
                ->join('s.treasury', 't')
                ->andWhere('LOWER(t.nom) LIKE :nom')
                ->setParameter('nom', '%' . $this->type->trim($data->name) . '%');
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('s.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if (isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD) {
            $dateD = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('s.date >= :dateD')
                ->setParameter('dateD', $dateD);
        }
        if (isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF) {
            $dateF =  new \DateTime($data->dateF);
            $query = $query
                ->andWhere('s.date <= :dateF')
                ->setParameter('dateF', $dateF);
        }
        if (isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create) {
            $create = new \DateTime($data->create);
                $query = $query
                ->andWhere("s.createdAt = :create")
                ->setParameter('create', $create);
        }
        if (isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min) {
            $query = $query
                ->andWhere('s.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min));
        }
        if (isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max) {
            $query = $query
                ->andWhere("s.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max));
        }
        if (isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code) {
            $query = $query
                ->andWhere('LOWER(s.code) LIKE :code')
                ->setParameter('code', '%' . $this->type->trim($data->code) . '%');
        }
        if (isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre) {
            $query = $query
                ->orderBy('s.date', $this->type->trim($data->ordre));
        }
       
        // if (isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0) {
        //     $query = $query
        //         ->setMaxResults($data->count);
        // }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Agency|null $agency
     * @return QueryBuilder
     */
    public function agency(?Agency $agency)
    {
        if (isset($agency) && $agency) {
            return $this->createQueryBuilder('s')
                ->andWhere('s.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('s');
    }


    // /**
    //  * @return Supply[] Returns an array of Supply objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Supply
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
