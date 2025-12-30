<?php

namespace App\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Owner;
use App\Utils\TypeVariable;
use App\Entity\Client\Construction;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Construction|null find($id, $lockMode = null, $lockVersion = null)
 * @method Construction|null findOneBy(array $criteria, array $orderBy = null)
 * @method Construction[]    findAll()
 * @method Construction[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ConstructionRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Construction::class);
    }
    /**
     * @param Agency|null $agency
     * @return Construction[]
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
     * @return integer Returns an number of Construction objects
     */
    public function findRowBoard($dateDeb, $dateFin, $agency)
    {
        $query = $this->agency($agency);
        if (isset ($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if (isset ($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @return integer Returns an number of Construction objects
     */
    public function findCountBoard($dateDeb, $dateFin, $agency)
    {
        $query = $this->agency($agency)->select('COUNT(c.uuid)');
        if (isset ($dateDeb) && $dateDeb) {
            $query = $query
                ->andWhere('c.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if (isset ($dateFin) && $dateFin) {
            $query = $query
                ->andWhere('c.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    /**
     * @return Construction[] Returns an array of Construction objects
     */
    public function findFilter($data, $agency, $ticket=null)
    {
        $query = $this->agency($agency);

        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                    ->leftJoin('c.ticket', 't')
                    ->leftJoin('t.user', 'user')
                    ->andWhere('user.id = :uuidU')
                    ->setParameter('uuidU', $data->name);
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('c.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic){
            $query = $query
                ->join('c.trustee', 'trustee')
                ->andWhere('trustee.id = :pid')
                ->setParameter('pid', $data->syndic)
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('c.dateD >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('c.dateF <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($data->create);
            $query = $query
                ->andWhere("c.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(c.code) LIKE :code')
                ->setParameter('code', '%'.$data->code.'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(c.type) = :type')
                ->setParameter('type', $data->categorie)
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('c.nom', $data->ordre)
            ;
        }
        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {

            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('c.trustee', 'trustee1')
                    ->andWhere("trustee1 IS NULL");
            }else{
                $query = $query
                    ->join('c.trustee', 'trustee1');
            }
        }
        if(isset($ticket) && TypeVariable::is_not_null($ticket) && $ticket){
            $query = $query
                ->leftJoin('c.ticket', 'ticket')
                ->andWhere('LOWER(ticket.objet) LIKE :objet')
                ->setParameter('objet', '%'.$ticket.'%')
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
     * @return Construction[] Returns an array of Construction objects
     */
    public function findList($data, $agency, $ticket=null)
    {
        $query = $this->agency($agency);
        if (isset($data->list) && TypeVariable::is_not_null($data->list) && $data->list) {

            if ($data->list == "LOCATIVE") {
                $query = $query
                    ->leftJoin('c.trustee', 'trustee')
                    ->andWhere("trustee IS NULL");
            }else{
                $query = $query
                    ->join('c.trustee', 'trustee');
            }
        }

        if (isset($ticket) && TypeVariable::is_not_null($ticket) && $ticket) {
          
            $query = $query
                ->join('c.ticket', 'ticket')
                ->andWhere('ticket.id = :idTicket')
                ->setParameter('idTicket', $ticket->getId());
        }

        if (isset($data->homeCo) && TypeVariable::is_not_null($data->homeCo) && $data->homeCo) {
          
            $query = $query
                ->join('c.homeCo', 'homeCo')
                ->andWhere('homeCo.uuid = :idHomeCo')
                ->setParameter('idHomeCo', $data->homeCo);
        }   


      
    ;

        $query = $query
            ->setMaxResults(10)
            ->orderBy("c.id", "DESC")
        ;
        return $query->getQuery()->getResult();
    }


    public function agency($agency)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }


    // /**
    //  * @return Construction[] Returns an array of Construction objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('c.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Construction
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
