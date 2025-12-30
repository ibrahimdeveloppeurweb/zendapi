<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Client\EcheanceFolder;
use App\Entity\Client\FolderCustomer;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method EcheanceFolder|null find($id, $lockMode = null, $lockVersion = null)
 * @method EcheanceFolder|null findOneBy(array $criteria, array $orderBy = null)
 * @method EcheanceFolder[]    findAll()
 * @method EcheanceFolder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class EcheanceFolderRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, EcheanceFolder::class);
    }

    /**
    * @return EcheanceFolder[] Returns an array of EcheanceFolder objects
    */
    public function findBoard($dateDeb, $dateFin, $agency, $verif, $name, $motif)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('e.folder', 'f')
            ->andWhere('f.motif = :motif')
            ->setParameter('motif', $motif)
        ;
        if(isset($dateDeb) && $dateDeb){
            $dateD = $verif ? new \DateTime($this->type->trim($dateDeb)) : $dateDeb;
            $query = $query
                ->andWhere('e.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($name) && TypeVariable::is_not_null($name) && $name){
            if ($motif === FolderCustomer::MOTIF['MAISON']) {
                $query = $query
                    ->join('e.folder', 'fo')
                    ->join('fo.houses', 'h')
                    ->join('h.home', 'ho')
                    ->join('ho.promotion', 'p')
                    ->andWhere('LOWER(p.libelle) LIKE :lib')
                    ->setParameter('lib', '%'.$this->type->trim($name).'%')
                ;
                ;
            }
            if ($motif === FolderCustomer::MOTIF['LOT']) {
                $query = $query
                    ->join('e.folder', 'fo')
                    ->join('fo.houses', 'hou')
                    ->join('hou.lot', 'l')
                    ->join('l.islet', 'il')
                    ->join('il.subdivision', 's')
                    ->andWhere('LOWER(s.nom) LIKE :nom')
                    ->setParameter('nom', '%'.$this->type->trim($name).'%')
                ;
            }
        }
        if(isset($dateFin) && $dateFin){
            $dateF = $verif ? new \DateTime($this->type->trim($dateFin)) : $dateFin;
            $query = $query
                ->andWhere('e.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }

        return $query->getQuery()->getResult();
    }

    public function agency($agency)
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.agency = :agency')
            ->setParameter('agency', $agency)
        ;
    }

    // /**
    //  * @return EcheanceFolder[] Returns an array of EcheanceFolder objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('e.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?EcheanceFolder
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}