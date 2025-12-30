<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use Doctrine\ORM\ORMException;
use App\Entity\Client\OptionWallet;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<OptionWallet>
 *
 * @method OptionWallet|null find($id, $lockMode = null, $lockVersion = null)
 * @method OptionWallet|null findOneBy(array $criteria, array $orderBy = null)
 * @method OptionWallet[]    findAll()
 * @method OptionWallet[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OptionWalletRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, OptionWallet::class);
    }
    
    public function findLatestByHouse($agency, $house): ?OptionWallet
    {
        $query = $this->agency($agency);
        $query
            ->leftJoin('o.house', 'h')
            ->andWhere('h.id = :uuid')
            ->setParameter('uuid', $house->getId())
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults(1)
        ; 
        return $query->getQuery() ->getOneOrNullResult();
    }   

    /**
     * Filter graphe sum des options pqr mois 
     * @param object $data
     * @param Agency|null $agency
     * @return float
     */
    public function findByBoard($agency, $wallet, $debut=null, $fin=null, $type=null)
    {   
        $query = $this->agency($agency)->join('o.wallet', 'w');
    
        // Initialize the column to sum based on the type
        $sumColumn = 'o.soldeNew';
    
        switch ($type) {
            case "LOYER":
                $sumColumn = 'o.loyer';
                break;
            case "CAUTION_OWNER":
                $sumColumn = 'o.caution';
                break;
            case "COMMISSION_OWNER":
                $sumColumn = 'o.commission';
                break;
            case "COMMISION_LOYER":
                $sumColumn = 'o.commission';
                break;
            case "CAUTION":
                $sumColumn = 'o.caution';
                break;
            case "DEPENSE":
                $sumColumn = 'o.spent';
                break;
            case "HONORAIRE":
                $sumColumn = 'o.honoraire';
                break;
            case "TVA_COMMISSION":
                $sumColumn = 'o.impotCommission';
                break;
            case "TIMBRE":
                $sumColumn = 'o.timbre';
                break;
            case "DROITS_ENREGISTREMENT":
                $sumColumn = 'o.droitEnregistrement';
                break;
            case "FRAIS_DOSSIER":
                $sumColumn = 'o.fraisDossierLocation';
                break;
            case "FRAIS_ASSURANCE":
                $sumColumn = 'o.fraisAssurance';
                break;
            case "AUTRE":
                $sumColumn = 'o.autre';
                break;
            case "CIE_SODECI":
                $sumColumn = 'o.cieSodeci';
                break;
            default:
                // Optionnel : gérer le cas où le type n'est pas reconnu
                return null;
        }
    
        // Construire la requête avec la colonne à sommer
        if ($sumColumn !== null) {
            $query->select('SUM(' . $sumColumn . ') as montant');
        }

        
        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('o.type = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($wallet) && TypeVariable::is_not_null($wallet) && $wallet){
            $query = $query
                ->andWhere('w.id = :uuid')
                ->setParameter('uuid', $wallet->getId())
            ;
        }
        if(isset($debut) && TypeVariable::is_not_null($debut) && $debut){
            $query = $query
                ->andWhere('o.date >= :dateD')
                ->setParameter('dateD', $debut)
            ;
        }
        if(isset($fin) && TypeVariable::is_not_null($fin) && $fin){
            $query = $query
                ->andWhere('o.date <= :dateF')
                ->setParameter('dateF', $fin)
            ;
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }

    /**
    * @return OptionWallet[] Returns an array of OptionWallet objects
    */
    public function findFilter($wallet, $agency, $data, $type=null, $house=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('o.wallet', 'w')
            ->leftJoin('o.invoice', 'i')
            ->leftJoin('o.house', 'h')
            ->leftJoin('o.payment', 'p')
            ->leftJoin('p.invoice', 'in')
            ->leftJoin('i.contract', 'c')
            ->leftJoin('in.contract', 'cn')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('cn.rental', 're')
            ->leftJoin('r.house', 'ho')
            ->leftJoin('re.house', 'hou')
        ;
        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('o.type = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($wallet) && TypeVariable::is_not_null($wallet) && $wallet){
            $query = $query
                ->andWhere('w.id = :uuid')
                ->setParameter('uuid', $wallet->getId())
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->andWhere('h.id = :houseId OR ho.id = :houseId OR hou.id = :houseId')
                ->setParameter('houseId', $house->getId())
            ;
        }
       
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('o.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('o.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        $query = $query->orderBy('o.date', 'ASC');
        return $query->getQuery()->getResult();
    }

    /**
    * @return OptionWallet[] Returns an array of OptionWallet objects
    */
    public function findByListing($agency, $wallet, $data, $type)
    {
        $query = $this->agency($agency);
        $query = $query->join('o.wallet', 'w');
        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('o.type = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($wallet) && TypeVariable::is_not_null($wallet) && $wallet){
            $query = $query
                ->andWhere('w.id = :uuid')
                ->setParameter('uuid', $wallet->getId())
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('o.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('o.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        $query = $query->orderBy('o.createdAt', 'ASC');
        return $query->getQuery()->getResult();
    }

    /**
    * @return OptionWallet[] Returns an array of OptionWallet objects
    */
    public function findDashboard($agency, $wallet, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('o.wallet', 'w')
        ;
        if(isset($wallet) && TypeVariable::is_not_null($wallet) && $wallet){
            $query = $query
                ->andWhere('w.id = :uuid')
                ->setParameter('uuid', $wallet->getId())
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('o.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('o.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        $query = $query->orderBy('o.createdAt', 'ASC');
        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(OptionWallet $entity, bool $flush = true): void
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
    public function remove(OptionWallet $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return OptionWallet[] Returns an array of OptionWallet objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('o.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?OptionWallet
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
