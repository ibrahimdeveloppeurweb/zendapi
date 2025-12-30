<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\FolderCustomer;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method InvoiceFolder|null find($id, $lockMode = null, $lockVersion = null)
 * @method InvoiceFolder|null findOneBy(array $criteria, array $orderBy = null)
 * @method InvoiceFolder[]    findAll()
 * @method InvoiceFolder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoiceFolderRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, InvoiceFolder::class);
    }


    /**
    * @return InvoiceFolder[] Returns an array of InvoiceFolder objects
    */
    public function findFilter($data, $customer, $agency)
    {
        $query = $this->agency($agency);

        if(isset($customer) && $customer){
            $query = $query
                ->join('i.folder', 'f')
                ->join('f.customer', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $customer->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->join('i.folder', 'f')
                ->join('f.customer', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('i.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->join('i.folder', 'f')
                ->andWhere('LOWER(f.code) LIKE :Ccode')
                ->setParameter('Ccode', '%'.$this->type->trim($data->bien).'%')
            ;
        }
        if(isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && $data->dateD){
            $dateD = new \DateTime($this->type->trim($data->dateD));
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($data->dateF) && TypeVariable::is_not_null($data->dateF) && $data->dateF){
            $dateF = new \DateTime($this->type->trim($data->dateF));
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($data->create) && TypeVariable::is_not_null($data->create) && $data->create){
            $create = new \DateTime($this->type->trim($data->create));
            $query = $query
                ->andWhere("i.createdAt = :create")
                ->setParameter('create', $create)
            ;
        }
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(i.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $data->etat)
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', $data->categorie)
            ;
        }
        if(isset($data->min) && TypeVariable::is_not_null($data->min) && $data->min){
            $query = $query
                ->andWhere('i.montant >= :min')
                ->setParameter('min', $this->type->trim($data->min))
            ;
        }
        if(isset($data->max) && TypeVariable::is_not_null($data->max) && $data->max){
            $query = $query
                ->andWhere("i.montant <= :max")
                ->setParameter('max', $this->type->trim($data->max))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->orderBy('i.createdAt', $this->type->trim($data->ordre))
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
    * @return InvoiceFolder[] Returns an array of InvoiceFolder objects
    */
    public function findBoard($dateDeb, $dateFin, $agency, $verif, $name, $motif)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.folder', 'f')
            ->andWhere('f.motif = :motif')
            ->setParameter('motif', $motif)
        ;
        if(isset($name) && TypeVariable::is_not_null($name) && $name){
            if ($motif === FolderCustomer::MOTIF['MAISON']) {
                $query = $query
                    ->join('i.folder', 'fo')
                    ->join('fo.houses', 'h')
                    ->join('h.home', 'ho')
                    ->join('ho.promotion', 'p')
                    ->andWhere('LOWER(p.libelle) LIKE :lib')
                    ->setParameter('lib', '%'.$name.'%')
                ;
            }
            if ($motif === FolderCustomer::MOTIF['LOT']) {
                $query = $query
                    ->join('i.folder', 'fo')
                    ->join('fo.houses', 'h')
                    ->join('h.lot', 'l')
                    ->join('l.islet', 'il')
                    ->join('il.subdivision', 's')
                    ->andWhere('LOWER(s.nom) LIKE :nom')
                    ->setParameter('nom', '%'.$name.'%')
                ;
            }
        }
        if(isset($dateDeb) && $dateDeb){
            $dateD = $verif ? new \DateTime($dateDeb) : $dateDeb;
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $dateF = $verif ? new \DateTime($dateFin) : $dateFin;
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
    * @return InvoiceFolder[] Returns an array of InvoiceFolder objects
    */
    public function findByEtatFolder($folder, $type, $agency)
    {
        $query = $this->agency($agency);

        if ($type === "DOSSIER") {
            $query = $query
                ->join('i.folder', 'f')
                ->andWhere('f.id = :uuid')
                ->setParameter('uuid', $folder->getId())
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', InvoiceFolder::ETAT['SOLDE'])
            ;
        }
        if ($type === "RESILIATION"){
            $query = $query
                ->join('i.terminate', 't')
                ->join('t.folder', 'f')
                ->andWhere('f.id = :uuid')
                ->setParameter('uuid', $folder->getId())
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', InvoiceFolder::ETAT['SOLDE'])
            ;

        }
        return $query->getQuery()->getResult();
    }

    /**
    * @return InvoiceFolder[] Returns an array of InvoiceFolder objects
    */
    public function findByCustomer($customer, $agency)
    {
        $query = $this->agency($agency);

        if ($customer) {
            $query = $query
                ->join('i.folder', 'f')
                ->join('f.customer', 'c')
                ->andWhere('c.uuid = :uuid')
                ->setParameter('uuid', $customer->getId())
            ;
        }
        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return InvoiceFolder[] Returns an array of InvoiceFolder objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('f.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?InvoiceFolder
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}