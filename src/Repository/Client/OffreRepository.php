<?php

namespace App\Repository\Client;

use App\Entity\Client\Offre;
use App\Utils\TypeVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Offre>
 *
 * @method Offre|null find($id, $lockMode = null, $lockVersion = null)
 * @method Offre|null findOneBy(array $criteria, array $orderBy = null)
 * @method Offre[]    findAll()
 * @method Offre[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OffreRepository extends ServiceEntityRepository
{
  

      /** @var TypeVariable $type */
      private $type;
      public function __construct(ManagerRegistry $registry, TypeVariable $type)
      {
          $this->type = $type;
          parent::__construct($registry, Offre::class);
      }
  

    /**
    * @return Offre[] Returns an array of Offre objects
    */
 
    public function findFilter(object $data, $agency,$status)
    {
        $query = $this->agency($agency);
        $query
            ->andWhere('o.status = :status')
            ->setParameter('status',$status);
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('o.createdAt >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('o.createdAt <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("o.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('o.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(p.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('o.id', $this->type->trim($data->ordre))
            ;
        }
        if(isset($data->count) && TypeVariable::is_not_null($data->count) && (int)$data->count !== 0){
            $query = $query
                ->setMaxResults($data->count)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    public function agency($agency)
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }
    public function findByWebMenu(object $data)
    {
        $query = $this->createQueryBuilder("o");
        if (
            isset($data->type) &&
            TypeVariable::is_not_null($data->type) &&
            $data->type
        ) {
            if ($data->type === "LOCATION") {
                $query = $query
                    ->andWhere("o.type = :type")
                    ->setParameter("type", Offre::TYPE["LOCATIVE"])
                    ->orderBy("o.createdAt", "DESC");
            } elseif ($data->type === "VENTE") {
                $query = $query
                    ->andWhere("o.type != :locationType")
                    ->setParameter("locationType", "LOCATIVE")
                    ->orderBy("o.createdAt", "DESC");
            }elseif ($data->type === "PROMOTION") {
                $query = $query
                    ->join("o.parent", "parent")
                    ->andWhere("parent.type = :parentType")
                    ->setParameter("parentType", "PROMOTION")
                    ->orderBy("o.createdAt", "DESC");
            }elseif ($data->type === "LOTISSEMENT") {
                $query = $query
                    ->join("o.parent", "parent")
                    ->andWhere("parent.type = :parentType")
                    ->setParameter("parentType", "LOTISSEMENT")
                    ->orderBy("o.createdAt", "DESC");
            }
        }
        if (
            isset($data->programme) &&
            TypeVariable::is_not_null($data->programme) &&
            $data->programme
        ) {
            $query = $query
                ->join("o.parent", "pa")
                ->join("pa.promotion", "pro")
                ->andWhere("pro.uuid = :uuidPro")
                ->setParameter("uuidPro", $data->programme);
        }
        if (
            isset($data->lotissement) &&
            TypeVariable::is_not_null($data->lotissement) &&
            $data->lotissement
        ) {
            $query = $query
                ->join("o.parent", "pa")
                ->join("pa.subdivision", "sub")
                ->andWhere("sub.uuid = :uuidSub")
                ->setParameter("uuidSub", $data->lotissement);
        }
        return $query->getQuery()->getResult();
    }

    public function findAllByType($type, $data = null, $limit = null)
    {
        $query = $this->createQueryBuilder("o");
        if (isset($data)) {
            if (isset($data->ville) && $data->ville != null) {
                $query = $query
                    ->andWhere("o.ville = :ville")
                    ->setParameter("ville", $data->ville);
            }
            if (isset($data->commune) && $data->commune != null) {
                $query = $query
                    ->andWhere("o.commune = :commune")
                    ->setParameter("commune", $data->commune);
            }
            if (isset($data->quartier) && $data->quartier != null) {
                $query = $query
                    ->andWhere("o.quartier = :quartier")
                    ->setParameter("quartier", $data->quartier);
            }
            if (isset($data->price)) {
                $query = $query
                    ->andWhere("o.montant BETWEEN :minPrice AND :maxPrice")
                    ->setParameter("minPrice", $data->price->minPrice)
                    ->setParameter("maxPrice", $data->price->minPrice);
            }
            if (isset($data->area)) {
                $query = $query
                    ->andWhere("o.superficie BETWEEN :minArea AND :maxArea")
                    ->setParameter("minArea", $data->area->minArea)
                    ->setParameter("maxArea", $data->area->minArea);
            }
        }
        if (isset($type) && $type) {
            if ($type === "LOCATION") {
                $query = $query
                    ->andWhere("o.type = :type")
                    ->setParameter("type", Offre::TYPE["LOCATIVE"])
                    ->orderBy("o.createdAt", "DESC");
            } elseif ($type === "VENTE") {
                $query = $query
                    ->andWhere("o.type != :locationType")
                    ->setParameter("locationType", "VENTE")
                    ->orderBy("o.createdAt", "DESC");
                if (
                    isset($data->propertyType) &&
                    $data->propertyType == "BIEN"
                ) {
                    if (isset($data->typeMaison) && $data->typeMaison != null) {
                        $query = $query
                            ->andWhere("o.type = :type2")
                            ->setParameter("type2", $data->typeMaison);
                    }
                    if (isset($data->rooms) && $data->rooms != null) {
                        $query = $query
                            ->andWhere("o.nbPiece = :rooms")
                            ->setParameter("rooms", $data->rooms);
                    }
                    if (isset($data->domaine) && $data->domaine != null) {
                        $query = $query
                            ->join("o.house", "house")
                            ->andWhere("house.domaine = :domaine")
                            ->setParameter("domaine", $data->domaine);
                    }
                    if (isset($data->viabilise) && $data->viabilise != null) {
                        $query = $query
                            ->join("o.house", "house1")
                            ->andWhere("house1.viabilisation = :viabilise")
                            ->setParameter("viabilise", $data->viabilise);
                    }
                }
            } elseif ($type === "PROMOTION" || $type === "PROGRAMME") {
                $query = $query
                    ->join("o.parent", "parent")
                    ->andWhere("parent.type = :parentType")
                    ->setParameter("parentType", "PROMOTION")
                    ->orderBy("o.createdAt", "DESC");
                if (
                    isset($data->propertyType) &&
                    ($data->propertyType == "PROMOTION" || $data->propertyType == "PROGRAMME")
                ) {
                    if (isset($data->promotion) && $data->promotion != null) {
                        $query = $query
                            ->join("parent.promotion", "promo")
                            ->andWhere("promo.id = :promotion")
                            ->setParameter("promotion", $data->promotion);
                    }
                    if (isset($data->batiment) && $data->batiment != null) {
                        $query = $query
                            ->join("parent.promotion", "promo2")
                            ->join("promo2.buildings", "building")
                            ->andWhere("building.id = :batiment")
                            ->setParameter("batiment", $data->batiment);
                    }
                    if (isset($data->typeBien) && $data->typeBien != null) {
                        $query = $query
                            ->join("o.typeBien", "typeBien")
                            ->andWhere("typeBien.id = :typeBien")
                            ->setParameter("typeBien", $data->typeBien);
                    }
                    if (isset($data->rooms) && $data->rooms != null) {
                        $query = $query
                            ->andWhere("o.nbPiece = :rooms")
                            ->setParameter("rooms", $data->rooms);
                    }
                }
            } elseif ($type === "LOTISSEMENT") {
                $query = $query
                    ->join("o.parent", "parent")
                    ->andWhere("parent.type = :parentType")
                    ->setParameter("parentType", "LOTISSEMENT")
                    ->orderBy("o.createdAt", "DESC");
                if (
                    isset($data->propertyType) &&
                    $data->propertyType == "LOTISSEMENT"
                ) {
                    if (
                        isset($data->lotissement) &&
                        $data->lotissement != null
                    ) {
                        $query = $query
                            ->join("parent.subdivision", "sub")
                            ->andWhere("sub.id = :lotissement")
                            ->setParameter("lotissement", $data->lotissement);
                    }
                    if (isset($data->lot) && $data->lot != null) {
                        $query = $query
                            ->join("parent.subdivision", "sub2")
                            ->join("sub2.lots", "lot")
                            ->andWhere("lot.id = :lot")
                            ->setParameter("lot", $data->lot);
                    }
                }
            }
        }
        if (isset($limit)) {
            $query = $query->setMaxResults($limit);
        }
        return $query->getQuery()->getResult();
    }

    public function findCheckReservation($data, $agency, $prospect) {

        $query = $this->agency($agency);

        if(isset($prospect) && TypeVariable::is_not_null($prospect) && $prospect){
            $query = $query
                ->leftJoin('o.reservation', 're')
                ->leftJoin('re.prospect', 'p')
                ->andWhere('re.paye = :paye')
                ->andWhere('p.id = :uuid')
                ->setParameter('paye', 'OUI')
                ->setParameter('uuid', $prospect->getId());
        }
            
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
            $query = $query->setMaxResults(30)  ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function add(Offre $entity, bool $flush = true): void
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
    public function remove(Offre $entity, bool $flush = true): void
    {
        $this->_em->remove($entity);
        if ($flush) {
            $this->_em->flush();
        }
    }

    // /**
    //  * @return Offre[] Returns an array of Offre objects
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
    public function findOneBySomeField($value): ?Offre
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
