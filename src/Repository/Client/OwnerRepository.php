<?php

namespace App\Repository\Client;

use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Mandate;
use App\Entity\Client\Owner;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Owner|null find($id, $lockMode = null, $lockVersion = null)
 * @method Owner|null findOneBy(array $criteria, array $orderBy = null)
 * @method Owner[]    findAll()
 * @method Owner[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OwnerRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        $this->type = $type;
        parent::__construct($registry, Owner::class);
    }

    /**
     * @param Agency|null $agency
     * @return Owner[]
     */
    public function findByDashViewer(?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        if(isset($data->dateD) && $data->dateD){
            $dateDeb = new \DateTime($data->dateD);
            $query = $query
                ->andWhere('o.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($data->dateF) && $data->dateF){
            $dateFin = new \DateTime($data->dateF);
            $query = $query
                ->andWhere('o.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            $query = $query
                    ->join('o.houses', 'h')
                    ->join('h.mandate', 'm')
                    ->andWhere('m.etat = :etat')
                    ->setParameter('etat', $data->etat);
           
        }
        $query = $query->orderBy('o.createdAt', 'DESC');

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer un proprietaire si il vous est attribuer
     * @param User|null $user
     * @param Agency|null $agency
     * @return Owner[]
     */
    public function findByAttribution(?User $user, $data, $agency, $syndic)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('o.houses', 'h')
            ->leftJoin('h.rentals', 'r')
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('h.attribuates', 'at')
                ->join('at.user', 'u')
                ->andWhere('u.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }
        $query = $query
            ->select('DISTINCT o')
            ->orderBy('o.createdAt', 'DESC')
        ;
        if((isset($data->all) && $data->all !== 'ALL')){
            $query = $query->setMaxResults(30);
        }
        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer un proprietaire a partir d'un partie de son nom
     * @param string|null $nom
     * @param Agency|null $agency
     * @return Owner|null
     */
    public function findLikeNom(?string $nom, ?Agency $agency): ?Owner
    {
        $query = $this->agency($agency);
        if(isset($nom) && TypeVariable::is_not_null($nom) && $nom){
            $query = $query
                ->andWhere('LOWER(o.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($nom).'%')
                ->orderBy('o.nom', 'ASC')
                ->setMaxResults(1)
            ;
        }
        return (isset($nom) && TypeVariable::is_not_null($nom)) ? $query->getQuery()->getOneOrNullResult() : null;
    }
    
    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency $agency
     * @return Owner[]
     */
    public function findArrayBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, Agency $agency)
    {
        $query = $this->agency($agency);
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('o.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('o.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->join('o.houses', 'h')
                ->join('h.mandate', 'm')
                ->andWhere('m.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return $query->orderBy('o.id', 'DESC')->getQuery()->setMaxResults(10)->getResult();
    }
    
    /**
     * @param \DateTime|null $dateDeb
     * @param \DateTime|null $dateFin
     * @param Agency|null $agency
     * @param string|null $etat
     * @return Owner[]
     */
    public function findRowBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat, $data=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('o.houses', 'h')
            ->leftJoin('h.mandate', 'm');

        // if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
        //     $query = $query
        //         ->andWhere('o.id = :ownerId')
        //         ->setParameter('ownerId', $data->name)
        //     ;
        // }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('o.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('o.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            if ($etat !== 'INVALIDE') {
                $query = $query
                    ->andWhere('m.etat = :etat')
                    ->setParameter('etat', $etat)
                ;
            } else {
                $query = $query
                    ->andWhere('m.etat <> :etat')
                    ->setParameter('etat', Mandate::ETAT['VALIDE'])
                ;
            }
            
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
    public function findCountBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, ?Agency $agency, ?string $etat): int
    {
        $query = $this->agency($agency);
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('o.createdAt >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('o.createdAt <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->join('o.houses', 'h')
                ->join('h.mandate', 'm')
                ->andWhere('m.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }
        return count($query->getQuery()->getResult());
    }
    
    /**
     * @param object $data
     * @param Agency $agency
     * @param User|null $user
     * @return Owner[]
     */
    public function findFilter(object $data, Agency $agency, ?User $user=null, ?string $etatM=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('o.houses', 'h')
            ->leftJoin('h.rentals', 'r')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('LOWER(o.nom) LIKE :nom')
                ->setParameter('nom', '%'.$this->type->trim($data->name).'%')
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('h.attribuates', 'AT')
                ->join('AT.user', 'U')
                ->andWhere('U.id = :uuid')
                ->setParameter('uuid', $user->getId())
            ;
        }

        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('o.createBy', 'u')
                ->andWhere('u.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        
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
        if(isset($data->code) && TypeVariable::is_not_null($data->code) && $data->code){
            $query = $query
                ->andWhere('LOWER(o.code) LIKE :code')
                ->setParameter('code', '%'.$this->type->trim($data->code).'%')
            ;
        }
        if(isset($data->categorie) && TypeVariable::is_not_null($data->categorie) && $data->categorie){
            $query = $query
                ->andWhere('LOWER(o.type) = :type')
                ->setParameter('type', $this->type->trim($data->categorie))
            ;
        }
        if(isset($data->ordre) && TypeVariable::is_not_null($data->ordre) && $data->ordre){
            $query = $query
                ->select('DISTINCT o')
                ->orderBy('o.nom', $this->type->trim($data->ordre))
            ;
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat) {
            if ($data->etat == "ACTICF" || $data->etat == "INACTICF"  ) {
                $query = $query
                    ->join('o.houses', 'h')
                    ->join('h.mandate', 'm')
                    ->andWhere('m.etat = :etat')
                    ->setParameter('etat', $data->etat);
            }else {
                $query = $query
                    ->andWhere('h.mandate IS NULL');
            }
           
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
            return $this->createQueryBuilder('o')
                ->andWhere('o.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('o');
    }
}