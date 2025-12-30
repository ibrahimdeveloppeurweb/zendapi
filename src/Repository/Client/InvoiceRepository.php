<?php

namespace App\Repository\Client;

use App\Entity\Client\GroupedContract;
use DateTime;
use App\Utils\TypeVariable;
use App\Entity\Client\House;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Entity\Client\Tenant;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Entity\Client\Payment;
use App\Entity\Client\ShortContract;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @method Invoice|null find($id, $lockMode = null, $lockVersion = null)
 * @method Invoice|null findOneBy(array $criteria, array $orderBy = null)
 * @method Invoice[]    findAll()
 * @method Invoice[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class InvoiceRepository extends ServiceEntityRepository
{
    /** @var TypeVariable $type */
    private $type;
    public function __construct(ManagerRegistry $registry, TypeVariable $type)
    {
        parent::__construct($registry, Invoice::class);
        $this->type = $type;
    }
    
    /**
     * @param string|null $etat
     * @param Agency $agency
     * @param User|null $user
     * @param House|null $house
     * @param Tenant|null $tenant
     * @param Contract|null $short
     * @param Contract|null $contract
     * @return Invoice[]
     */
    public function findByAttribution(?User $user=null, $data, ?Agency $agency, ?House $house=null, ?Contract $contract=null, ?Contract $short=null, ?Tenant $tenant=null)
    {
        $query = $this->agency($agency);
        if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$data->etat])
            ;
        }
        if(isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$data->type])
            ;
        }
        if(isset($house) && TypeVariable::is_not_null($house) && $house){
            $query = $query
                ->join('i.contract', 'con')
                ->join('con.rental', 're')
                ->join('re.house', 'hou')
                ->andWhere('hou.id = :house')
                ->setParameter('house', $house->getId())
            ;
        }
        if(isset($contract) && TypeVariable::is_not_null($contract) && $contract){
            $query = $query
                ->join('i.contract', 'c')
                ->andWhere('c.id = :contract')
                ->setParameter('contract', $contract->getId())
            ;
        }
        if(isset($short) && TypeVariable::is_not_null($short) && $short){
            $query = $query
                ->join('i.short', 's')
                ->andWhere('s.id = :short')
                ->setParameter('short', $short->getId())
            ;
        }
        if(isset($tenant) && TypeVariable::is_not_null($tenant) && $tenant){
            $query = $query
                ->join('i.contract', 'co')
                ->join('co.tenant', 't')
                ->andWhere('t.id = :tenant')
                ->setParameter('tenant', $tenant->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all !== 'ALL'){
        }else{
            $query = $query->setMaxResults(30);
        }
        $query = $query->orderBy('i.createdAt', 'DESC') ;

        return $query->getQuery()->getResult();
    }

    /**
     * Recuperer toutes les factures de loyer dont la date de facture
     * est differente de la date de loyer
     * @param Agency|null $agency
     * @return Invoice[]
     */
    public function findDateRent(?Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.rent', 'r')
            ->andWhere('i.date <> r.date')
            ->andWhere('i.type = :type')
            ->setParameter('type', Invoice::TYPE['LOYER'])
        ;
        return $query->getQuery()->getResult();
    }

    /**
     * @param Contract $contract
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param Agency|null $agency
     * @return Invoice[]
     */
    public function findRecouvrement(Contract $contract, ?\DateTime $dateD, ?\DateTime $dateF, ?Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query->leftJoin('i.contract', 'c');
        $query = $query
            ->join('c.rental', 'rental')
            ->join('rental.contracts', 'ca')
            ->andWhere('ca.id = :id')
            ->setParameter('id', $contract->getId())
            ->andWhere('i.type = :type')
            ->setParameter('type', Invoice::TYPE['LOYER'])
        ;
        if(isset($dateD) && $dateD) {
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF) {
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * Liste des factures d'un contrat en fonction de l'etat
     * @param Contract $contract
     * @param string|null $etat
     * @param User|null $user
     * @param Agency $agency
     * @return Invoice[]
     */
    public function findByContrat(Contract $contract, ?string $etat, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->andWhere('c.id = :uuid')
            ->setParameter('uuid', $contract->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$etat])
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * Liste des factures d'un locataire en fonction de l'etat et du type de facture
     * @param Contract $contract
     * @param string|null $etat
     * @param string|null $etat
     * @param User|null $user
     * @param Agency $agency
     * @return Invoice[]
     */
    public function findByTenant(Tenant $tenant, ?string $etat, ?string $type, Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$etat])
            ;
        }
        if(isset($type) && TypeVariable::is_not_null($type) && $type){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Contract $contract
     * @param Agency $agency
     * @return Invoice[]
     */
    public function findByContractNonSlode(Contract $contract, Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->andWhere('c.id = :uuid')
            ->setParameter('uuid', $contract->getId())
            ->andWhere('i.etat <> :etat')
            ->setParameter('etat', Invoice::ETAT['SOLDE'])
        ;

        return $query->getQuery()->getResult();
    }
    
    /**
     * Liste des facture non soldés
     * @param Contract|null $contract
     * @param Tenant|null $tenant
     * @param User|null $user
     * @param string $etat
     * @param string|null $type
     * @param Agency $agency
     * @return Invoice[]
     */
    public function findByNoSolde(?Contract $contract, ?Tenant $tenant, string $etat, ?string $type, Agency $agency, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('i.etat <> :etat')
            ->setParameter('etat', Invoice::ETAT[$etat])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if (isset($type) && TypeVariable::is_not_null($type) && $type) {
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }
        if (isset($tenant) && $tenant) {
            $query = $query
                ->join('i.contract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :ten')
                ->setParameter('ten', $tenant->getId())
            ;
        }
        if (isset($contract) && $contract) {
            $query = $query
                ->join('i.contract', 'co')
                ->andWhere('co.id = :cont')
                ->setParameter('cont', $contract->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }

    public function findByNoSoldeGrouped(?GroupedContract $contract, ?Tenant $tenant, string $etat, ?string $type, Agency $agency, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('i.etat <> :etat')
            ->setParameter('etat', Invoice::ETAT[$etat])
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.groupedContract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if (isset($type) && TypeVariable::is_not_null($type) && $type) {
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }
        if (isset($tenant) && $tenant) {
            $query = $query
                ->join('i.groupedContract', 'c')
                ->join('c.tenant', 't')
                ->andWhere('t.id = :ten')
                ->setParameter('ten', $tenant->getId())
            ;
        }
        if (isset($contract) && $contract) {
            $query = $query
                ->join('i.groupedContract', 'co')
                ->andWhere('co.id = :cont')
                ->setParameter('cont', $contract->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @param Agency $agency
     * @param User|null $user
     * @param House|null $house
     * @param string|null $dateD
     * @param string|null $dateF
     * @param string|null $mode
     * @return Invoice[]
     */
    public function findFilterRepayment(Agency $agency, ?House $house, ?string $dateD, ?string $dateF, ?string $mode, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('i.type = :loyer OR i.type = :entree')
            ->andWhere('i.etat = :solde OR i.etat = :cours OR i.etat = :impaye')
            ->setParameter('loyer', Invoice::TYPE['LOYER'])
            ->setParameter('entree', Invoice::TYPE['ENTREE'])
            ->setParameter('solde', Invoice::ETAT['SOLDE'])
            ->setParameter('cours', Invoice::ETAT['EN COURS'])
            ->setParameter('impaye', Invoice::ETAT['IMPAYE'])
        ;
        //Recuperer uniquement les facture qui ont des paiements encore non reverse
        $query = $query
            ->leftJoin('i.payments', 'p')
            ->andWhere('p.reverse = :reverse')
            ->setParameter('reverse', Payment::REVERSE['NON'])
        ;
        if(isset($house) && $house){
            $query = $query
                ->join('i.contract', 'C')
                ->join('C.rental', 'rE')
                ->join('rE.house', 'H')
                ->andWhere('H.id = :id')
                ->setParameter('id', $house->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($mode) && TypeVariable::is_not_null($mode) && $mode === "LOYER"){
            if(isset($dateD) && TypeVariable::is_not_null($dateD) && $dateD){
                $debut = new \DateTime($dateD);
                $query = $query
                    ->andWhere('i.date >= :deb')
                    ->setParameter('deb', $debut)
                ;
            }
            if(isset($dateF) && TypeVariable::is_not_null($dateF) && $dateF){
                $fin = new \DateTime($dateF);
                $query = $query
                    ->andWhere('i.date <= :fin')
                    ->setParameter('fin', $fin)
                ;
            }
        }
        if(isset($mode) && TypeVariable::is_not_null($mode) && $mode === "PAIEMENT"){
            if(isset($dateD) && TypeVariable::is_not_null($dateD) && $dateD){
                $debut =  new \DateTime($dateD);
                $query = $query
                    ->andWhere('p.date >= :debut')
                    ->setParameter('debut', $debut)
                ;
            }
            if(isset($dateF) && TypeVariable::is_not_null($dateF) && $dateF){
                $fin =  new \DateTime($dateF);
                $query = $query
                    ->andWhere('p.date <= :fin')
                    ->setParameter('fin', $fin)
                ;
            }
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Agency $agency
     * @param User|null $user
     * @param House|null $house
     * @param string|null $dateD
     * @param string|null $dateF
     * @param string|null $mode
     * @return Invoice[]
     */
    public function findFilterRepayments(Agency $agency, ?House $house, ?string $dateD, ?string $dateF, ?string $mode, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('i.type = :loyer OR i.type = :entree')
            ->andWhere('i.etat = :solde OR i.etat = :cours OR i.etat = :impaye')
            ->setParameter('loyer', Invoice::TYPE['LOYER'])
            ->setParameter('entree', Invoice::TYPE['ENTREE'])
            ->setParameter('solde', Invoice::ETAT['SOLDE'])
            ->setParameter('cours', Invoice::ETAT['EN COURS'])
            ->setParameter('impaye', Invoice::ETAT['IMPAYE'])
        ;
        //Recuperer uniquement les facture qui ont des paiements encore non reverse
        $query = $query
            ->leftJoin('i.payments', 'p')
            ->andWhere('p.reverse = :reverse')
            ->orWhere('p IS NULL')
            ->setParameter('reverse', Payment::REVERSE['NON'])
        ;

        if(isset($house) && $house){
            $query = $query
                ->join('i.contract', 'C')
                ->join('C.rental', 'rE')
                ->join('rE.house', 'H')
                ->andWhere('H.id = :id')
                ->setParameter('id', $house->getId())
            ;
        }

        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }

        if((isset($dateD) && TypeVariable::is_not_null($dateD) && $dateD) && (isset($dateF) && TypeVariable::is_not_null($dateF) && $dateF)) {
            $debut = new \DateTime($dateD);
            $fin = new \DateTime($dateF);
            $query = $query->andWhere("(i.date BETWEEN :dateD AND :dateF) OR (p.date BETWEEN :dateD AND :dateF)")
                        ->setParameter("dateD", $debut)
                        ->setParameter("dateF", $fin)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Agency $agency
     * @param User|null $user
     * @param House|null $house
     * @param string|null $dateD
     * @param string|null $dateF
     * @param string|null $mode
     * @return Invoice[]
     */
    public function findFilterRepaymentss(Agency $agency, ?House $house, ?string $dateD, ?string $dateF, ?string $mode, ?User $user=null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->andWhere('i.type = :loyer OR i.type = :entree')
            ->andWhere('i.etat = :solde OR i.etat = :cours OR i.etat = :impaye')
            ->setParameter('loyer', Invoice::TYPE['LOYER'])
            ->setParameter('entree', Invoice::TYPE['ENTREE'])
            ->setParameter('solde', Invoice::ETAT['SOLDE'])
            ->setParameter('cours', Invoice::ETAT['EN COURS'])
            ->setParameter('impaye', Invoice::ETAT['IMPAYE'])
        ;
        //Recuperer uniquement les facture qui ont des paiements encore non reverse
        $query = $query
            ->leftJoin('i.payments', 'p')
            ->andWhere('p.reverse = :reverse')
            ->orWhere('p IS NULL')
            ->setParameter('reverse', Payment::REVERSE['NON'])
        ;

        if(isset($house) && $house){
            $query = $query
                ->join('i.contract', 'C')
                ->join('C.rental', 'rE')
                ->join('rE.house', 'H')
                ->andWhere('H.id = :id')
                ->setParameter('id', $house->getId())
            ;
        }

        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }

        if(isset($dateD) && TypeVariable::is_not_null($dateD) && $dateD){
            $debut = new \DateTime($dateD);
            $query = $query
                ->andWhere('i.date >= :debut')
                ->setParameter('debut', $debut)
            ;
        }

        if(isset($dateF) && TypeVariable::is_not_null($dateF) && $dateF){
            $fin = new \DateTime($dateF);
            $query = $query
                ->andWhere('i.date <= :fin')
                ->setParameter('fin', $fin)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Contract $contract
     * @param Agency $agency
     * @param string|null $type
     * @param string|null $typeR
     * @return Invoice[]
     */
    public function findAvance(Contract $contract, Agency $agency, ?string $type, ?string $typeR)
    {
        $query = $this->agency($agency);
        if (isset($contract) && $contract) {
            $query = $query
                ->join('i.contract', 'c')
                ->andWhere('c.id =:uuid')
                ->setParameter('uuid', $contract->getId())
            ;
        }
        if (isset($type) && TypeVariable::is_not_null($type) && $type) {
            $query = $query
                ->andWhere('i.type =:type')
                ->setParameter('type', $type)
            ;
        }
        if (isset($typeR) && TypeVariable::is_not_null($typeR) && $typeR) {
            $query = $query
                ->join('i.rent', 'r')
                ->andWhere('r.type =:typer')
                ->setParameter('typer', $typeR)
            ;
        }
        return $query->getQuery()->getResult();
    }
    public function findAvanceGrouped(GroupedContract $contract, Agency $agency, ?string $type, ?string $typeR)
    {
        $query = $this->agency($agency);
        if (isset($contract) && $contract) {
            $query = $query
                ->join('i.groupedContract', 'c')
                ->andWhere('c.id =:uuid')
                ->setParameter('uuid', $contract->getId())
            ;
        }
        if (isset($type) && TypeVariable::is_not_null($type) && $type) {
            $query = $query
                ->andWhere('i.type =:type')
                ->setParameter('type', $type)
            ;
        }
        if (isset($typeR) && TypeVariable::is_not_null($typeR) && $typeR) {
            $query = $query
                ->join('i.rent', 'r')
                ->andWhere('r.type =:typer')
                ->setParameter('typer', $typeR)
            ;
        }
        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Contract|ShortContract $contract
     * @param User|null $user
     * @param string|null $type
     * @param Agency $agency
     * @param string $trie
     * @return Invoice[]
     */
    public function findByTypeContract($contract, ?string $type, Agency $agency, string $trie, ?User $user)
    {
        $query = $this->agency($agency);
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if($trie === 'CONTRAT') {
            $query = $query
                ->join('i.contract', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $contract->getId())
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', Invoice::ETAT['SOLDE'])
            ;
        } else if($trie === 'SHORT') {
            $query = $query
                ->join('i.short', 's')
                ->andWhere('s.id = :uuid')
                ->setParameter('uuid', $contract->getId())
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', Invoice::ETAT['SOLDE'])
            ;
        }
        if (isset($type) && TypeVariable::is_not_null($type)) {
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
            ;     
        }

        return $query->getQuery()->getResult();
    }

    public function findByTypeGroupedContract($contract, ?string $type, Agency $agency, string $trie, ?User $user)
    {
        $query = $this->agency($agency);
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.groupedContract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if($trie === 'CONTRAT') {
            $query = $query
                ->join('i.groupedContract', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $contract->getId())
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', Invoice::ETAT['SOLDE'])
            ;
        } else if($trie === 'SHORT') {
            $query = $query
                ->join('i.short', 's')
                ->andWhere('s.id = :uuid')
                ->setParameter('uuid', $contract->getId())
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', Invoice::ETAT['SOLDE'])
            ;
        }
        if (isset($type) && TypeVariable::is_not_null($type)) {
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param string|null $dateDeb
     * @param string|null $dateFin
     * @param Agency|null $agency
     * @param string|null $type
     * @param string|null $etat
     * @return float
     */
    public function findTotalBoardDefault(?string $dateDeb, ?string $dateFin, ?Agency $agency, ?string $type, ?string $etat): float
    {   
        $query = $this->agency($agency)->select('SUM(i.montant) as montant');
        if(isset($dateDeb) && TypeVariable::is_not_null($dateDeb) && $dateDeb){
            $dateD = new \DateTime($dateDeb);
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateFin) && TypeVariable::is_not_null($dateFin) && $dateFin){
            $dateF = new \DateTime($dateFin);
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($type) && TypeVariable::is_not_null($type) && $type !== null){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }
        if(isset($etat) && TypeVariable::is_not_null($etat) && $etat !== null){
            $query = $query
                ->join('i.payments', 'p')
                ->andWhere('p.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }

        /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param string|null $etat
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return  Invoice[]
     */
    public function findTotalRowBoard(?\DateTime $dateD, ?\DateTime $dateF, ?string $type, ?string $etat, ?Agency $agency, $data =null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateD) && TypeVariable::is_not_null($dateD)){
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($dateF)){
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($type) && $type !== 'TOUT'){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param string|null $etat
     * @param Agency|null $agency
     * @param string|null $locataire
     * @return float
     */
    public function findTotalBoard(?\DateTime $dateD, ?\DateTime $dateF, ?string $type, ?string $etat, ?Agency $agency, $data =null): float
    {
        $query = $this->agency($agency)->select('SUM(i.montant) as montant');
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateD) && TypeVariable::is_not_null($dateD)){
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && TypeVariable::is_not_null($dateF)){
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($type) && $type !== 'TOUT'){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return (float)$query->getQuery()->getSingleScalarResult();
    }


        /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param string|null $etat
     * @param Agency|null $agency
     * @return Invoice[]
     */
    public function findRowBoard(?\DateTime $dateD, ?\DateTime $dateF, ?string $type, ?string $etat, ?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($type) && $type !== 'TOUT'){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param string|null $etat
     * @param Agency|null $agency
     * @return integer
     */
    public function findCountBoard(?\DateTime $dateD, ?\DateTime $dateF, ?string $type, ?string $etat, ?Agency $agency, $data): int
    {
        $query = $this->agency($agency)->select('COUNT(i.uuid)');
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($type) && $type !== 'TOUT'){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
            ;
        }
        if(isset($etat) && $etat !== null){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', $etat)
            ;
        }

        return (int)$query->getQuery()->getSingleScalarResult();
    }
    
    /**
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param string|null $type
     * @param Agency|null $agency
     * @return Invoice[]
     */
    public function findBoard(?\DateTime $dateD, ?\DateTime $dateF, ?string $type, ?Agency $agency, $data)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->join('h.owner', 'o')
        ;
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('c.id = :tenantId')
                ->setParameter('tenantId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->autre)
            ;
        }
        if(isset($dateD) && $dateD){
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF){
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        if(isset($type) && $type !== 'TOUT'){
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE[$type])
            ;
        }

        return $query->getQuery()->getResult();
    }

    /**
     * @param \DateTime $dateDeb
     * @param \DateTime $dateFin
     * @param Agency $agency
     */
    public function findOwnerBoard(?\DateTime $dateDeb, ?\DateTime $dateFin, Agency $agency, $owner, $data, $etat, $operation='COUNT')
    {
        if(isset($operation) && TypeVariable::is_not_null($operation) && $operation && $operation == 'SUM'){
            $query = $this->agency($agency)->select('SUM(i.montant) as montant');
        }else{
            $query = $this->agency($agency)->select('COUNT(i.uuid)');
        }

        $query = $query
            ->leftJoin('i.contract', 'c')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('c.etat = :etatC')
            ->andWhere('i.type = :rentType')
            ->setParameter('rentType', Invoice::TYPE['LOYER'])
            ->setParameter('etatC', Contract::ETAT['ACTIF'])
        ;
        if(isset($etat)  && TypeVariable::is_not_null($etat) && $etat){
            $query = $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$etat])
            ;
        }
        if(isset($owner) && $owner){
            $query = $query
                ->andWhere('o.id = :ownerUuid')
                ->setParameter('ownerUuid', $owner->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('o.id = :ownerId')
                ->setParameter('ownerId', $data->name)
            ;
        }
        if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
            $query = $query
                ->andWhere('h.id = :houseId')
                ->setParameter('houseId', $data->bien)
            ;
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('r.id = :autreId')
                ->setParameter('autreId', $data->autre)
            ;
        }
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('r.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('r.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($operation) && TypeVariable::is_not_null($operation) && $operation && $operation == 'SUM'){
            return (float)$query->getQuery()->getSingleScalarResult();
        }else{
            return (int)$query->getQuery()->getSingleScalarResult();
        }
    }
    
    /**
     * @param House $house
     * @param User|null $user
     * @param Agency|null $agency
     * @param DateTime|null $dateDeb
     * @param DateTime|null $dateFin
     * @return Invoice[]
     */
    public function findByRepayment(?Agency $agency, House $house, ?\DateTime $dateDeb, ?\DateTime $dateFin, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.rental', 'r')
            ->join('r.house', 'h')
            ->andWhere('h.id = :uuid')
            ->setParameter('uuid', $house->getId())
        ;
        if(isset($dateDeb) && $dateDeb){
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateDeb)
            ;
        }
        if(isset($dateFin) && $dateFin){
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateFin)
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param Tenant $tenant
     * @param string|null $type
     * @param Agency|null $agency
     * @param User|null $user
     * @return Invoice[]
     */
    public function findByTypeTenant(Tenant $tenant, ?string $type, ?Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->join('c.tenant', 't')
            ->andWhere('t.id = :uuid')
            ->setParameter('uuid', $tenant->getId())
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($type) && TypeVariable::is_not_null($type)) {
            $query = $query
                ->andWhere('i.type = :type')
                ->setParameter('type', $type)
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * Liste des factures en fonction du contrat dont l'etat est different de l'etat renvoyé
     * @param Contract $contract
     * @param string|null $etat
     * @param Agency|null $agency
     * @param User|null $user
     * @return void
     */
    public function findByEtatExceptContract(Contract $contract, ?string $etat, ?Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->join('i.contract', 'c')
            ->andWhere('c.id = :uuid')
            ->setParameter('uuid', $contract->getId())
            ->andWhere('i.etat <> :etat')
            ->setParameter('etat', $etat)
        ;
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->join('i.contract', 'CON')
                ->join('CON.rental', 'REN')
                ->join('REN.house', 'HOU')
                ->leftJoin('HOU.attribuates', 'at')
                ->leftJoin('at.user', 'U')
                ->andWhere('U.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }

        return $query->getQuery()->getResult();
    }
    
    /**
     * @param object $data
     * @param User|null $user
     * @param Tenant|null $tenant
     * @param Agency|null $agency
     * @return Invoice[]
     */
    public function findFilter(object $data, ?Tenant $tenant, ?Agency $agency, ?User $user = null)
    {
        $query = $this->agency($agency);
        $query = $query
            ->leftJoin('i.contract', 'c')
            ->leftJoin('c.tenant', 't')
            ->leftJoin('c.rental', 'r')
            ->leftJoin('r.house', 'h')
            ->leftJoin('h.owner', 'o')
            ->andWhere('c.etat <> :etatC')
            ->setParameter('etatC', Contract::ETAT['RESILIE']);
        ;
        if(isset($tenant) && $tenant){
            $query = $query
                ->andWhere('t.id = :uuid')
                ->setParameter('uuid', $tenant->getId())
            ;
        }
        if(isset($user) && TypeVariable::is_not_null($user) && $user && $user->getIsRoot() == false){
            $query = $query
                ->leftJoin('h.attribuates', 'a')
                ->leftJoin('a.user', 'u')
                ->andWhere('u.id = :user')
                ->setParameter('user', $user->getId())
            ;
        }
        if(isset($data->name) && TypeVariable::is_not_null($data->name) && $data->name){
            $query = $query
                ->andWhere('t.id = :uuidN')
                ->setParameter('uuidN', $data->name)
            ;
        }
        if (isset($data->user) && TypeVariable::is_not_null($data->user) && $data->user) {
            $query = $query
                ->join('i.createBy', 'us')
                ->andWhere('us.id = :uuidU')
                ->setParameter('uuidU', $data->user);
        }
        if(isset($data->autre) && TypeVariable::is_not_null($data->autre) && $data->autre){
            $query = $query
                ->andWhere('o.id = :uuidO')
                ->setParameter('uuidO', $data->autre);
            ;
        }
        if($data->type !== "FILTRE_MOBILE"){
            if(isset($data->bien) && TypeVariable::is_not_null($data->bien) && $data->bien){
                $query = $query
                    ->andWhere('h.id = :uuidH')
                    ->setParameter('uuidH', $data->bien);
                ;
            }
        }else{
            $query = $query
                ->andWhere('c.id = :conUuuid')
                ->setParameter('conUuuid', $data->bien);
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
        if(
            isset($data->type) && TypeVariable::is_not_null($data->type) && $data->type &&
            !isset($data->statut)
        ){
            $query = $query
                ->andWhere('LOWER(i.type) = :type')
                ->setParameter('type', $this->type->trim($data->type))
            ;
        }
        if(isset($data->statut) && TypeVariable::is_not_null($data->statut) && $data->statut){
            $query = $query
                ->andWhere('LOWER(i.type) = :statut')
                ->setParameter('statut', $this->type->trim($data->statut))
            ;
        }
        if ($data->type !== "FILTRE_MOBILE") {
            if(isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat){
                $query = $query
                    ->andWhere('i.etat = :etat')
                    ->setParameter('etat', $this->type->trim($data->etat))
                ;
            }
        } else {
            //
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
                ->orderBy('i.libelle', $this->type->trim($data->ordre))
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
     * Listes de toutes les factures non soldé
     * @return Invoice[]
     */
    public function findInvoiceNotPaid()
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.etat <> :val')
            ->setParameter('val', Invoice::ETAT['SOLDE'])
            ->getQuery()
            ->getResult()
        ;
    }
    
    /**
     * @param Contract $contrat
     * @param string|null $etat
     * @return Invoice[]
     */
    public function findByContratTypeRent(Contract $contrat, ?string $etat)
    {
        $query = $this->createQueryBuilder('i');
        if (isset($contrat) && $contrat) {
            $query
                ->join('i.contract', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $contrat->getId())
            ;
        }
        if (isset($etat) && $etat) {
            $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$etat])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['LOYER'])
            ;
        }else{
            $query
                ->join('i.rent', 'r')
                ->andWhere('r.date < :date')
                ->setParameter('date', new \DateTime('now'))
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', Invoice::ETAT['SOLDE'])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['LOYER'])
            ;
        }
        return $query->getQuery()->getResult();
    }

    /**
     * @param Contract $contrat
     * @param string|null $etat
     * @return Invoice[]
     */
    public function findByGroupedContratTypeRent(GroupedContract $contrat, ?string $etat)
    {
        $query = $this->createQueryBuilder('i');
        if (isset($contrat) && $contrat) {
            $query
                ->join('i.groupedContract', 'c')
                ->andWhere('c.id = :uuid')
                ->setParameter('uuid', $contrat->getId())
            ;
        }
        if (isset($etat) && $etat) {
            $query
                ->andWhere('i.etat = :etat')
                ->setParameter('etat', Invoice::ETAT[$etat])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['LOYER'])
            ;
        }else{
            $query
                ->join('i.rent', 'r')
                ->andWhere('r.date < :date')
                ->setParameter('date', new \DateTime('now'))
                ->andWhere('i.etat <> :etat')
                ->setParameter('etat', Invoice::ETAT['SOLDE'])
                ->andWhere('i.type = :type')
                ->setParameter('type', Invoice::TYPE['LOYER'])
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
            return $this->createQueryBuilder('i')
                ->andWhere('i.agency = :agency')
                ->setParameter('agency', $agency)
            ;
        }
        return $this->createQueryBuilder('i');
    }

    /**
     * @param Contract $contract
     * @param \DateTime|null $dateD
     * @param \DateTime|null $dateF
     * @param Agency|null $agency
     * @return Invoice[]
     */
    public function findRecouvrements(Contract $contract, ?\DateTime $dateD, ?\DateTime $dateF, ?Agency $agency)
    {
        $query = $this->agency($agency);
        $query = $query->leftJoin('i.contract', 'c');
        $query = $query
            ->andWhere('c.id = :id')
            ->setParameter('id', $contract->getId())
            ->andWhere('i.type = :type')
            ->setParameter('type', Invoice::TYPE['LOYER'])
        ;
        if(isset($dateD) && $dateD) {
            $query = $query
                ->andWhere('i.date >= :dateD')
                ->setParameter('dateD', $dateD)
            ;
        }
        if(isset($dateF) && $dateF) {
            $query = $query
                ->andWhere('i.date <= :dateF')
                ->setParameter('dateF', $dateF)
            ;
        }
        return $query->getQuery()->getResult();
    }
}