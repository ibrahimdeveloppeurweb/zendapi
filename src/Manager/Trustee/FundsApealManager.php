<?php

namespace App\Manager\Trustee;

use App\Utils\TypeVariable;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\TypeTantieme;
use App\Entity\Trustee\FundsApeal;
use App\Entity\Trustee\OptionFundsApeal;
use App\Entity\Client\Owner;
use App\Entity\Budget\Budget;
use App\Entity\Budget\LoadCategory;
use App\Exception\ExceptionApi;

use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Budget\OptionBudgetRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Trustee\HomeCoRepository;
//use App\Mailing\SyndicMailing;

use DateTime;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FundsApealManager
{
    private $em;
    private $type;
    private $trusteeRepository;
    private $fundsApealRepository;
    private $typeTantiemeRepository;
    private $tantiemeRepository;
    private $loadCategoryRepository;
    private $optionBugetRepository;
    private $ownerRepository;
    private $houseRepository;
    private $rentalRepository;
    private $homeCoRepository;
    private $budgetRepository;
    private $syndicMailing;
    private $ownerCoRepository;

    public function __construct(
        EntityManagerInterface $em,
        TypeVariable $type,
        TrusteeRepository $trusteeRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        LoadCategoryRepository $loadCategoryRepository,
        BudgetRepository $budgetRepository,
        FundsApealRepository $fundsApealRepository,
        TantiemeRepository $tantiemeRepository,
        OptionBudgetRepository $optionBugetRepository,
        OwnerRepository $ownerRepository,
        HomeCoRepository $homeCoRepository,
        HouseRepository $houseRepository,
        RentalRepository $rentalRepository,
        OwnerCoRepository $ownerCoRepository,
        //SyndicMailing $syndicMailing
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        $this->loadCategoryRepository = $loadCategoryRepository;
        $this->budgetRepository = $budgetRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->ownerRepository = $ownerRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->optionBugetRepository = $optionBugetRepository;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->ownerCoRepository = $ownerCoRepository;
        //$this->syndicMailing = $syndicMailing;
    }

    /**
     * Liste des Syndics
     * @param array $parameters
     * @return FundsApeal[]
     */
    public function read($trustee = null, $ownerCo = null,$agency = null)
    {
        $response = [];
        if(isset($trustee) && $trustee != null){
            $response = $this->fundsApealRepository->findByTrustee($trustee);
            
        }
        else if(isset($ownerCo) && $ownerCo != null){
            $response = $this->fundsApealRepository->findByOwnerCo($ownerCo);
        }
        else{
            $response = $this->fundsApealRepository->findBy(["agency" => $agency], ["createdAt" => "DESC"]);
        }
        //$funds = $this->checkState($response, true);
        return array_reverse($response);
    }


    /**
     * Détails d'un appel de charges
     * @return FundsApeal
     */
    public function readOne($fundsApealUuid = null)
    {
        return $this->fundsApealRepository->findOneByUuid($fundsApealUuid);
    }

    /**
     * Filtrer les appels de charges en attente
     * @return array
     */
    public function hook($fundsApeals)
    {
        $funds = [];
        foreach ($fundsApeals as $k => $v) {
            if($fundsApeals[$k]->getEtat() !== 'ATTENTE') $funds[] = $fundsApeals[$k];
        }
        return $funds;
    }

    public function checkGeneration($budget, $state = 'GENERAL'){
        $generation = true;
        //DANS LE CAS D'UNE REGENERATION, ON VÉRIFIE SI DES PAIEMENTS ONT DÉJÀ ÉTÉ EFFECTUÉS 
        //SI C'EST LE CAS, ON RENVOIE UN MESSAGE D'ERREUR VU QU'ON NE PEUT PAS REGENERER DES APPELS DE CHARGES POUR LESQUELS DES PAIEMENTS ONT 
        //DÉJÀ ÉTÉ EFFECTUÉS
        
        if($state == 'GENERAL' && $budget->getGenererGeneral() == Budget::GENERER['OUI']){ 
            $genererG = false;
            $fundsA = $this->fundsApealRepository->findBy(['budget' => $budget, 'type' => 'GENERAL']);
            
            foreach ($fundsA as $k => $v) {
                $paymentsA = $fundsA[$k]->getFundsPayments();
                if(count($paymentsA) > 0) $genererG = true;
            }
            if($genererG){
                $generation = false;
            }
            
        }
        else if($state == 'RESERVE' && $budget->getGenererReserve() == Budget::GENERER['OUI']){ 
            $genererR = false;
            $fundsB = $this->fundsApealRepository->findBy(['budget' => $budget, 'type' => 'RESERVE']);
            foreach ($fundsB as $k => $v) {
                $paymentsB = $fundsB[$k]->getFundsPayments();
                if(count($paymentsB) > 0) $genererR = true;
            }
            if($genererR){
                $generation = false;
            }
        }
        return $generation;
    }

    public function checkTantiemeReserve($trustee, $state){
        $statut = ($state == 'GENERAL')?'':'RESERVE';
        $statutsMilliemes = [];
        $tantiemes = $this->tantiemeRepository->findBy(['trustee' => $trustee]);
        foreach ($tantiemes as $k => $v) {
            $statutsMilliemes[] = ($tantiemes[$k]->getTypeTantieme()->getStatut() == '')?'GENERAL':'RESERVE';
        }
        return \in_array($state, $statutsMilliemes);
    }

    /**
     * @param Budget $budget
     * @return array
     */
    public function generate($budget, $state = 'GENERAL', $trustee = null)
    {
        
        $annee = (isset($budget) && $budget !== null)?$budget->getAnneeEx():(new \DateTime('now'))->format('Y');
        $fundsApeals = [];
        $fundsApealsCleanDatas = [];
        $response = [];
        
        $type = ($state == 'GENERAL')?FundsApeal::TYPE['GENERAL']:FundsApeal::TYPE['RESERVE'];
      
        $fundsApealsCleanDatas = $this->fundsApealsCleanDatas($budget, $state, $trustee, $annee);
       
        foreach ($fundsApealsCleanDatas as $k => $v){ 
            $response[] = $this->addFundsApeal($annee, $trustee, $fundsApealsCleanDatas[$k], $budget, $type);
        }
        
        foreach ($response as $k => $v){ 
            foreach ($response[$k] as $k1 => $v2){ 
                $fundsApeals[] = $response[$k][$k1];
            }
        }
       
        //ON INDIQUE DANS LE BUDGET QUE LES APPELS DE CHARGES ONT DÉJÀ ÉTÉ GÉNÉRÉS
        
        if($budget !== null){ 
            if($state == 'GENERAL'){ 
                $budget->setGenererGeneral(Budget::GENERER['OUI']);
            }
            else if($state == 'RESERVE'){ 
                $budget->setGenererReserve(Budget::GENERER['OUI']);
            } 
            $this->em->persist($budget);
        }
        
        $this->em->flush();
        
        //ON ACTUALISE LES ÉTATS DES APPELS DE CHARGES
        $funds = $this->checkState($fundsApeals, true);
        $this->em->flush();
        return $this->hook($funds);  
    }


    public function fundsApealsCleanDatas($budget = null, $state = null, $syndic = null, $annee)
    {
        $trustee = ($budget !== null)?$budget->getTrustee():$syndic;
        $statut = ($state == 'GENERAL')?'':'RESERVE';
        $type = ($state == 'GENERAL')?FundsApeal::TYPE['GENERAL']:FundsApeal::TYPE['RESERVE'];
        //ON SUPPRIME LES APPELS DE FONDS DÉJÀ EXISTANTS
        $this->clearPreviousApeal($trustee, $annee, $type);

        $fundsRawDatas = [];
        $fundsApealsDatas = [];
        $fundsApealsCleanDatas = [];
        $owners = [];
        $totalTantiemes = 0;
        
        // On récupère la liste des propriétaires du syndic
        $homeCos = $this->homeCoRepository->findByTrustee($trustee);
        $rentals = $this->rentalRepository->findByTrustee($trustee);
        $houses = $this->houseRepository->findByTrustee($trustee);
        foreach ($homeCos as $key => $value) {
            $owners[] = $homeCos[$key]->getOwner();
        }
       
        //On récupère le mode de cotisation
        if($trustee->getMode() == Trustee::MODE_COTISATION['TANTIEME'] || $trustee->getMode() == null){
            //Si le mode correspond aux tantièmes
            // On récupère la liste des tantièmes du Syndic en fonction du statut défini

            //$tantiemeList = $this->tantiemeRepository->findByTypeTantiemeStatus($trustee, $statut);
            $tantiemes = $this->tantiemeRepository->findBy(['trustee' => $trustee]);
        
            foreach ($tantiemes as $k => $v) {
                if($tantiemes[$k]->getTypeTantieme()->getStatut() == $statut) $tantiemeList[] = $v;
            }
            
            //Somme tantièmes
            foreach ($tantiemeList as $tantieme) {
                $totalTantiemes += $tantieme->getValeur();
            }
           
            //return $tantiemeList;
            //Check if owner?
           
            foreach ($tantiemeList as $k => $v) {
              
                if($tantiemeList[$k]->getHomeCo() && $tantiemeList[$k]->getHomeCo() != null){
                    
                    $cotisation = 0;
                    $quotation = 0;
                    //$totalTantiemes = $tantiemeList[$k]->getTypeTantieme()->getTotalTantiemes();
                    // On calcul la cotisation pour chaque tantieme
                   
                    if($tantiemeList[$k]->getTypeTantieme()->getLoadCategory() !== null){
                        $libelle = $tantiemeList[$k]->getTypeTantieme()->getLoadCategory()->getLibelle();
                        $id = $tantiemeList[$k]->getTypeTantieme()->getLoadCategory()->getId();
                        if($state == 'GENERAL') $quotation = $tantiemeList[$k]->getValeur()/$tantiemeList[$k]->getTypeTantieme()->getTotalTantiemes();
                        if($state == 'RESERVE') $quotation = $tantiemeList[$k]->getValeur()/$tantiemeList[$k]->getTypeTantieme()->getTotalTantiemesReserve();
                        //on recupere le montant total de chaque cat
                        //Montant total de la catégorie de charge pour le budget courant
                        $budgetV =  $this->getBudgetV($tantiemeList[$k]->getTypeTantieme()->getLoadCategory(), $budget);
                        
                        //Montant restant de la catégorie de charge pour le budget de l'année précédente
                        $budgetR =  $this->getBudgetR($tantiemeList[$k]->getTypeTantieme()->getLoadCategory(), $budget);
                        $montantCharge = $quotation * ($budgetV - $budgetR);
                       
                        $fundsRawDatas[] = [
                            'tantieme' => $tantiemeList[$k]->getId(),
                            'chargeId' => $id,
                            'charge' => $libelle,
                            'montant' => round($montantCharge, 0),
                            'ownerId' => $tantiemeList[$k]->getHomeCo()->getOwnerCo()->getId(),
                            'owner' => $tantiemeList[$k]->getHomeCo()->getOwnerCo(),
                            'house' => $tantiemeList[$k]->getHouse(),
                            'rental' => null,
                            'homeCo' => $tantiemeList[$k]->getHomeCo(),
                        ];
                        
                    }
                    
                }
                else{
                    //unset($owners[$k]);
                    continue;
                }
            }
            
           
            if($fundsRawDatas == []) throw new ExceptionApi('Impossible de générer les appels de charges');
            $fundsApealsDumpDatas = [];
            
            foreach ($fundsRawDatas as  $data) {
                $key = $data['ownerId']."-".$data['chargeId'];
                
                if(array_key_exists($key, $fundsApealsDumpDatas)){
                    $fundsApealsDumpDatas[$key]['montant'] = $fundsApealsDumpDatas[$key]['montant'] + $data['montant'];
                    // $fundsApealsDumpDatas[$key]['lot'] = $fundsApealsDatas[$key]['lot']." & ".$lot;
                    //$fundsApealsDumpDatas[$key]['porte'] = $fundsApealsDatas[$key]['porte'].", ".$porte;
                } else {
                    $apeal = [
                        'charge' => $data['charge'],
                        'montant' => $data['montant'],
                        'owner' => $data['owner'],
                        'lot' => $data['homeCo']->getNom(), //Lot
                        'porte' => $data['homeCo']->getNumPorte(), //Lo
                        'house' => $data['homeCo'],
                        'rental' => $data['rental']
                    ];
                    $fundsApealsDumpDatas[$key] = $apeal;
                }
            }
            $fundsApealsDatas = $fundsApealsDumpDatas;

            $i=1;
            foreach ($fundsApealsDatas as $k => $v){ 
                $key = $fundsApealsDatas[$k]['owner']->getUuid();
                $i++;
               
                if(!array_key_exists($key, $fundsApealsCleanDatas)){
                    $fundsApealsCleanDatas[$key] = [
                        'libelle' => 'Appel de charges '.$annee.' - '.$fundsApealsDatas[$k]['owner']->getNom(),
                        'montant' => $fundsApealsDatas[$k]['montant'],
                        'payer' => 0,
                        'reste' => $fundsApealsDatas[$k]['montant'],
                        'lot' => $fundsApealsDatas[$k]['lot'],// filtrer & clean
                        'porte' => $fundsApealsDatas[$k]['porte'],// filtrer & clean
                        'owner' => $fundsApealsDatas[$k]['owner'],
                        'house' => $fundsApealsDatas[$k]['house'],
                        'rental' => $fundsApealsDatas[$k]['rental'],
                        'periode' => '',
                        'delai' => '',
                        'date' => '',
                        'etat' => FundsApeal::ETAT['ATTENTE'],
                        'options' => [
                            $fundsApealsDatas[$k]['charge'] => $fundsApealsDatas[$k]['montant']
                        ],
                    ];
                }
                else{
                    $lot = (strpos($fundsApealsDatas[$k]['lot'], $fundsApealsCleanDatas[$key]['lot']) != -1)?
                    $fundsApealsCleanDatas[$key]['lot']:
                    $fundsApealsCleanDatas[$key]['lot']." & ".$fundsApealsDatas[$k]['lot'];
    
                    $porte = (strpos($fundsApealsDatas[$k]['porte'], $fundsApealsCleanDatas[$key]['porte']) != -1)?
                    $fundsApealsCleanDatas[$key]['porte']:
                    $fundsApealsCleanDatas[$key]['porte']." & ".$fundsApealsDatas[$k]['porte'];
                    $fapeal = [
                        'libelle' => 'Appel de charges '.$annee.' - '.$fundsApealsDatas[$k]['owner']->getNom(),
                        'montant' => $fundsApealsCleanDatas[$key]['montant']+$fundsApealsDatas[$k]['montant'],
                        'payer' => 0,
                        'reste' => $fundsApealsDatas[$k]['montant'],
                        'lot' => $lot ,// filtrer & clean
                        'porte' => $porte ,// filtrer & clean
                        'owner' => $fundsApealsDatas[$k]['owner'],
                        'house' => $fundsApealsDatas[$k]['house'],
                        'rental' => $fundsApealsDatas[$k]['rental'],
                        'periode' => '',
                        'delai' => '',
                        'date' => '',
                        'etat' => FundsApeal::ETAT['ATTENTE'],
                        'options' => $fundsApealsCleanDatas[$key]['options']
                    ];
                    $fapeal['options'][$fundsApealsDatas[$k]['charge']] = $fundsApealsDatas[$k]['montant'];
    
                    $fundsApealsCleanDatas[$key] = $fapeal; 
                }
            }
            
        }
        else if($trustee->getMode() == Trustee::MODE_COTISATION['MONTANT_FIXE']){
            //Si le mode correspond aux montants fixes

            foreach ($rentals as $k => $v) {
                $fundsRawDatas[] = [
                    'tantieme' => null,
                    'chargeId' => null,
                    'charge' => null,
                    'montant' => $trustee->getMontantCotisation(),
                    'ownerId' => $v->getOwner()->getId(),
                    'owner' => $v->getOwner(),
                    'house' => null,
                    'rental' => $v,
                    'homeCo' => $v,
                ];
            }

            foreach ($houses as $k => $v) {
                $fundsRawDatas[] = [
                    'tantieme' => null,
                    'chargeId' => null,
                    'charge' => null,
                    'montant' => $trustee->getMontantCotisation(),
                    'ownerId' => $v->getOwner()->getId(),
                    'owner' => $v->getOwner(),
                    'house' => $v,
                    'rental' => null,
                    'homeCo' => $v,
                ];
            }
            
            $fundsApealsDumpDatas = [];
            foreach ($fundsRawDatas as $data) {
                $key = $data['ownerId']."-".$data['chargeId'];
                $lot = (isset($fundsRawDatas[$k]['house']) && $fundsRawDatas[$k]['house'])?$fundsRawDatas[$k]['house']->getNom():$fundsRawDatas[$k]['rental']->getPorte();
                $porte = (isset($fundsRawDatas[$k]['house']) && $fundsRawDatas[$k]['house'])?$fundsRawDatas[$k]['house']->getId():$fundsRawDatas[$k]['rental']->getPorte();

                if(array_key_exists($key, $fundsApealsDumpDatas)){
                    $fundsApealsDumpDatas[$key]['montant'] = $fundsApealsDumpDatas[$key]['montant'] + $data['montant'];
                    //$fundsApealsDumpDatas[$key]['lot'] = $fundsApealsDatas[$key]['lot']." & ".$lot;
                    //$fundsApealsDumpDatas[$key]['porte'] = $fundsApealsDatas[$key]['porte'].", ".$porte;
                } else {
                    $apeal = [
                        'charge' => $data['charge'],
                        'montant' => $data['montant'],
                        'owner' => $data['owner'],
                        'porte' => $porte ,//Lot
                        'lot' => $lot,//Lot
                        'house' => $data['house'],
                        'rental' => $data['rental']
                    ];
                    $fundsApealsDumpDatas[$key] = $apeal;
                }
            }
            
            $fundsApealsDatas = $fundsApealsDumpDatas;
           
            foreach ($fundsApealsDatas as $k => $v){ 
                $key = $fundsApealsDatas[$k]['owner']->getUuid();
                if(!array_key_exists($key, $fundsApealsCleanDatas)){
                    $fundsApealsCleanDatas[$key] = [
                        'libelle' => 'Appel de charges '.$annee.' - '.$fundsApealsDatas[$k]['owner']->getNom(),
                        'montant' => $fundsApealsDatas[$k]['montant'],
                        'payer' => 0,
                        'reste' => $fundsApealsDatas[$k]['montant'],
                        'lot' => $fundsApealsDatas[$k]['lot'],// filtrer & clean
                        'porte' => $fundsApealsDatas[$k]['porte'],// filtrer & clean
                        'owner' => $fundsApealsDatas[$k]['owner'],
                        'house' => $fundsApealsDatas[$k]['house'],
                        'rental' => $fundsApealsDatas[$k]['rental'],
                        'periode' => '',
                        'delai' => '',
                        'date' => '',
                        'etat' => FundsApeal::ETAT['ATTENTE'],
                        'options' => [],
                    ];
                }
                else{
                    $lot = (strpos($fundsApealsDatas[$k]['lot'], $fundsApealsCleanDatas[$key]['lot']) != -1)?
                    $fundsApealsCleanDatas[$key]['lot']:
                    $fundsApealsCleanDatas[$key]['lot']." & ".$fundsApealsDatas[$k]['lot'];
    
                    $porte = (strpos($fundsApealsDatas[$k]['porte'], $fundsApealsCleanDatas[$key]['porte']) != -1)?
                    $fundsApealsCleanDatas[$key]['porte']:
                    $fundsApealsCleanDatas[$key]['porte']." & ".$fundsApealsDatas[$k]['porte'];
                    $fapeal = [
                        'libelle' => 'Appel de charges '.$annee.' - '.$fundsApealsDatas[$k]['owner']->getNom(),
                        'montant' => $fundsApealsCleanDatas[$key]['montant']+$fundsApealsDatas[$k]['montant'],
                        'payer' => 0,
                        'reste' => $fundsApealsDatas[$k]['montant'],
                        'lot' => $lot ,// filtrer & clean
                        'porte' => $porte ,// filtrer & clean
                        'owner' => $fundsApealsDatas[$k]['owner'],
                        'house' => $fundsApealsDatas[$k]['house'],
                        'rental' => $fundsApealsDatas[$k]['rental'],
                        'periode' => '',
                        'delai' => '',
                        'date' => '',
                        'etat' => FundsApeal::ETAT['ATTENTE'],
                        'options' => []
                    ];
    
                    $fundsApealsCleanDatas[$key] = $fapeal; 
                }
            }

        }

        return $fundsApealsCleanDatas;
    }

    /**
     * @param array $data
     * @return array 
     */
    public function addFundsApeal($annee, $trustee, array $fundsApealsData, $budget = null, $type)
    {
       
        $funds = [];
        $numReserve = 1;
        $periodicite = $trustee->getCurrentMandate()->getPeriodicite();
        $delai = ($budget !== null)?$budget->getCreatedAt():null;
        if($type == 'RESERVE'){ 
            $funds =  $this->fundsApealRepository
                           ->findBy([
                                   "trustee" => $trustee, 
                                   "type" => $type,
                                   "annee" => $annee,
                               ]);
            if($funds && $funds !== []){ 
                $lastFunds = $funds[count($funds)-1];
                $lastNumReserve = $lastFunds->getNumReserve();
                $numReserve = $lastNumReserve+1;
            } 
        }
                               
        switch ($type) {
            case 'RESERVE':
                $periode = "Du 1er JANVIER AU 31 DÉCEMBRE ".$annee;
                $fundsApeal = new FundsApeal();
                
                $fundsApeal
                    ->setLibelle('Appel de charges Exceptionnel n°'.$numReserve.' '.$annee.' - '.$fundsApealsData['owner']->getNom())
                    ->setType($type)
                    ->setEtat(FundsApeal::ETAT['IMPAYER'])
                    ->setType($type)
                    ->setAnnee($annee)
                    ->setNumReserve($numReserve)
                    ->setPeriode($periode)
                    ->setNumLot($fundsApealsData['lot'])
                    ->setNumPorte($fundsApealsData['porte'])
                    ->setMontant($this->ceiledVal($fundsApealsData['montant']))
                    ->setReste($this->ceiledVal($fundsApealsData['montant']))
                    ->setDelai(new \DateTime('now'))
                    ->setDate(new \DateTime('now'))
                    ->setDateD(new \DateTime('01-01-'.$annee))
                    ->setDateF(new \DateTime('31-12-'.$annee))
                    ->setNotifDate(new \DateTime('01-01-'.$annee))
                    ->setPayer(0)
                    ->setOwnerCo($fundsApealsData['owner'])
                    ->setHomeCo($fundsApealsData['house'])
                    ->setRental($fundsApealsData['rental'])
                    ->setTrustee($trustee)
                    ->setBudget($budget)
                    ->setQuotePart($this->ceiledVal($fundsApealsData['montant']))
                    ->setAgency($trustee->getAgency())
                ;
                if($fundsApealsData['options'] !== []){ 
                    foreach ($fundsApealsData['options'] as $k1 => $v1) {
                            $optionFundsApeal = new OptionFundsApeal();
                            
                            $optionFundsApeal
                                ->setLibelle($k1)
                                ->setMontant($this->ceiledVal($fundsApealsData['options'][$k1]))
                                ->setFundsApeal($fundsApeal)
                                ;
                            $fundsApeal
                                ->addOptionFundsApeal($optionFundsApeal);
                            
                            $this->em->persist($optionFundsApeal);
                            
                    }
                }
                
                $fundsApealsData['owner']
                            ->addFundsApeal($fundsApeal)
                        ;
                $this->em->persist($fundsApeal);
                $this->em->persist($fundsApealsData['owner']);
                $funds[] = $fundsApeal;
                break;
            case 'GENERAL':
                if($periodicite == 'ANNUEL'){ 
                    $periode = "Du 1er JANVIER AU 31 DÉCEMBRE ".$annee;
                    $fundsApeal = new FundsApeal();
                    $fundsApeal
                        ->setLibelle('Appel de charges '.$annee.' - '.$fundsApealsData['owner']->getNom())
                        ->setType($type)
                        ->setEtat(FundsApeal::ETAT['EN COURS'])
                        ->setType($type)
                        ->setAnnee($annee)
                        ->setPeriode($periode)
                        ->setNumLot($fundsApealsData['lot'])
                        ->setNumPorte($fundsApealsData['porte'])
                        ->setMontant($this->ceiledVal($fundsApealsData['montant']))
                        ->setReste($this->ceiledVal($fundsApealsData['montant']))
                        //->setDelai($delai)
                        ->setDelai(new \DateTime('now'))
                        ->setDate(new \DateTime('now'))
                        ->setDateD(new \DateTime('01-01-'.$annee))
                        ->setDateF(new \DateTime('31-12-'.$annee))
                        ->setNotifDate(new \DateTime('01-01-'.$annee))
                        ->setPayer(0)
                        ->setOwnerCo($fundsApealsData['owner'])
                        ->setHomeCo($fundsApealsData['house'])
                        ->setRental($fundsApealsData['rental'])
                        ->setTrustee($trustee)
                        ->setBudget($budget)
                        ->setQuotePart($this->ceiledVal($fundsApealsData['montant']))
                        ->setAgency($trustee->getAgency())
                    ;
                    if($fundsApealsData['options'] !== []){ 
                        foreach ($fundsApealsData['options'] as $k1 => $v1) {
                                $optionFundsApeal = new OptionFundsApeal();
                                
                                $optionFundsApeal
                                    ->setLibelle($k1)
                                    ->setMontant($this->ceiledVal($fundsApealsData['options'][$k1]))
                                    ->setFundsApeal($fundsApeal)
                                    ;
                                $fundsApeal
                                    ->addOptionFundsApeal($optionFundsApeal);
                                
                                $this->em->persist($optionFundsApeal);
                                
                        }
                    }
                    
                    $fundsApealsData['owner']
                                ->addFundsApeal($fundsApeal)
                            ;
                    $this->em->persist($fundsApeal);
                    $this->em->persist($fundsApealsData['owner']);
                    $funds[] = $fundsApeal;
                }
                else if($periodicite == 'TRIMESTRIEL'){ 
                    $trimestre = ["Janvier, Février, Mars", "Avril, Mai, Juin", "Juillet, Août, Septembre", "Octobre, Novembre, Décembre"];
                    $indexMois = [3, 6, 9, 12];
        
                    $dateDArray = ['01-01', '01-04', '01-07', '01-10'];
                    $dateFArray = ['31-03', '30-06', '30-09', '31-12'];
        
                    $dividende = ($trustee->getMode() == Trustee::MODE_COTISATION['TANTIEME'])?4:1;
                    
                    for ($i=0; $i < 4; $i++) { 
                        $now = new \DateTime('01-01-'.$annee);
                        $dateD = new \DateTime($dateDArray[$i]."-".$annee);
                        $dateF = new \DateTime($dateFArray[$i]."-".$annee);
        
                        $intervalle = "+".((int) $indexMois[$i] - 1)." month";
                        
                        $d = $this->delay($now, "+".$intervalle, $periodicite);
                        $y = $d->format('Y');
                       
                        // dd($d);
                        $fundsApeal = new FundsApeal();

                       
                        $ownerCo  =  $this->ownerCoRepository->findOneByUuid($fundsApealsData['owner']->getUuid());
                        $homeCo  =  $this->homeCoRepository->findOneByUuid( isset($fundsApealsData['house'])? $fundsApealsData['house']->getUuid():null);
                       
                        $fundsApeal
                            ->setLibelle('Appel de charges '.$trimestre[$i].' '.$annee.' - '.$fundsApealsData['owner']->getNom())
                            ->setType($type)
                            ->setEtat(FundsApeal::ETAT['ATTENTE'])
                            ->setAnnee($annee)
                            ->setPeriode($trimestre[$i]." ".$annee)
                            ->setNumLot($fundsApealsData['lot'])
                            ->setNumPorte($fundsApealsData['porte'])
                            ->setMontant($this->ceiledVal($fundsApealsData['montant']/$dividende))
                            ->setDelai($d)
                            ->setDate(new \DateTime('now'))
                            ->setDateD($dateD)
                            ->setDateF($dateF)
                            ->setNotifDate($dateD)
                            ->setPayer(0)
                            ->setReste($this->ceiledVal($fundsApealsData['montant']/$dividende))
                            ->setOwnerCo($ownerCo)
                             ->setHomeCo($homeCo)
                             ->setRental($fundsApealsData['rental'])
                            ->setBudget($budget)
                            ->setTrustee($trustee)
                            ->setQuotePart($this->ceiledVal($fundsApealsData['montant']))
                            ->setAgency($trustee->getAgency())
                        ;
                        if($fundsApealsData['options'] !== []){
                            foreach ($fundsApealsData['options'] as $k1 => $v1) {
                                $optionFundsApeal = new OptionFundsApeal();
                                
                                $optionFundsApeal
                                    ->setLibelle($k1)
                                    ->setMontant(ceil($fundsApealsData['options'][$k1]/$dividende))
                                    ->setFundsApeal($fundsApeal)
                                    ;
                                $fundsApeal->addOptionFundsApeal($optionFundsApeal);
                                
                                $this->em->persist($optionFundsApeal);
                                
                            }
                        }
                        
                    $fundsApealsData['owner']->addFundsApeal($fundsApeal);
                    $this->em->persist($fundsApeal);
                    $this->em->persist($fundsApealsData['owner']);
                    $funds[] = $fundsApeal;
                    }
                }
                else if($periodicite == 'MENSUEL'){ 
                    $mois = ["01" => 'JANVIER', "02" => 'FEVRIER', "03" => 'MARS', "04" => 'AVRIL', "05" => 'MAI', "06" =>'JUIN',
                              "07" => 'JUILLET', "08" => 'AOUT', "09" => 'SEPTEMBRE', "10" => 'OCTOBRE', "11" => 'NOVEMBRE', "12" => 'DECEMBRE'];
        
                    $mois2 = ["1" => 'JANVIER', "2" => 'FEVRIER', "3" => 'MARS', "4" => 'AVRIL', "5" => 'MAI', "6" =>'JUIN',
                              "7" => 'JUILLET', "8" => 'AOUT', "9" => 'SEPTEMBRE', "10" => 'OCTOBRE', "11" => 'NOVEMBRE', "0" => 'DECEMBRE'];
        
                    $dateDArray = ['01-01', '01-02', '01-03', '01-04','01-05', '01-06', '01-07', '01-08','01-09', '01-10', '01-11', '01-12'];
                    $dateFArray = ['31-01', '27-02', '31-03', '30-04','31-05', '30-06', '31-07', '31-08','30-09', '31-10', '30-11', '31-12'];
        
                    $dividende = ($trustee->getMode() == Trustee::MODE_COTISATION['TANTIEME'])?12:1;
        
                    for ($i=0; $i < 12; $i++) { 
                        $intervalle = "+".((int) $i+1)." month";
                        $j = ($i<9)?"0".($i+1):$i+1;
                        
                        $d1 = $this->delay($now = new \DateTime('01-01-'.$annee), $intervalle, $periodicite);
        
                        $y1 = $d1->format('Y');
                        $m1 = $d1->format('m');
                        $n1 = ((int) $m1 - 1);
        
                        $dateD = new \DateTime($dateDArray[$i]."-".$annee);
                        $dateF = new \DateTime($dateFArray[$i]."-".$annee);
        
                        $dl = $d1->setDate($dateD->format('Y'), $dateD->format('m'), 15);
        
                        //$libelle = 'Appel de charges '.$mois[$j]." ".$dateD->format('Y').' - '.$fundsApealsData['owner']->getNom();
                        $libelle = 'Appel de charges '.$mois2[$n1]." ".$dateD->format('Y').' - '.$fundsApealsData['owner']->getNom();
                        $fundsApeal = new FundsApeal();
                        $fundsApeal
                            ->setLibelle($libelle)
                            ->setType($type)
                            ->setPeriode($mois2[$n1]." ".$annee)
                            ->setNumLot($fundsApealsData['lot'])
                            ->setNumPorte($fundsApealsData['porte'])
                            ->setEtat(FundsApeal::ETAT['ATTENTE'])
                            ->setAnnee($annee)
                            ->setMontant($this->ceiledVal($fundsApealsData['montant']/$dividende))
                            ->setReste($this->ceiledVal($fundsApealsData['montant']/$dividende))
                            ->setPayer(0)
                            ->setDelai($dl)
                            ->setDate(new \DateTime('now'))
                            ->setDateD($dateD)
                            ->setDateF($dateF)
                            ->setNotifDate($dateD)
                            ->setOwnerCo($fundsApealsData['owner'])
                            ->setHomeCo($fundsApealsData['house'])
                            ->setRental($fundsApealsData['rental'])
                            ->setBudget($budget)
                            ->setTrustee($trustee)
                            ->setQuotePart($this->ceiledVal($fundsApealsData['montant']))
                            ->setAgency($trustee->getAgency())
                        ;
                        
                        if($fundsApealsData['options'] !== []){
                            foreach ($fundsApealsData['options'] as $k1 => $v1) {
                                $optionFundsApeal = new OptionFundsApeal();
                                
                                $optionFundsApeal
                                    ->setLibelle($k1)
                                    ->setMontant($this->ceiledVal($fundsApealsData['options'][$k1]/$dividende))
                                    ->setFundsApeal($fundsApeal)
                                    ;
                                $fundsApeal
                                    ->addOptionFundsApeal($optionFundsApeal);
                                
                                $this->em->persist($optionFundsApeal);
                                
                            }
                        }
                        
                    $fundsApealsData['owner']
                                ->addFundsApeal($fundsApeal);
                    $this->em->persist($fundsApeal);
                    $this->em->persist($fundsApealsData['owner']);
                    $funds[] = $fundsApeal; 
                    }
                }
                break;
            
            default:
                # code...
                break;
        }
        return $funds;
    }

    public function clearPreviousApeal(Trustee $trustee, int $annee, $type)
    {
        if($type !== 'RESERVE'){
            $funds =  $this->fundsApealRepository
                        ->findBy([
                                    "trustee" => $trustee, 
                                    "type" => $type,
                                    "annee" => $annee,
                                ]);
                                
            foreach ($funds as $k => $v) {
                $this->em->remove($funds[$k]);
            }
            $this->em->flush();
        }
    }

    /**
     * @param FundsApeal[]  $funds
     * @return FundsApeal[] 
     */
    public function checkState($funds, $apealsCreated = false)
    {
        $now = new \DateTime('now');
        // Check states
        foreach ($funds as $k => $v) {
            //L'appel de charge est passé
            if($funds[$k]->getDateF() < $now){
                if($funds[$k]->getReste() > 0){
                    //IMPAYER
                    $funds[$k]->setEtat(FundsApeal::ETAT['IMPAYER']);
                }
                else if($funds[$k]->getReste() == 0 || $funds[$k]->getReste() < 0){
                    //PAYER
                    $funds[$k]->setEtat(FundsApeal::ETAT['PAYER']);
                }
            }

            //L'appel de charge est en cours
            if($funds[$k]->getDateD() < $now && $now < $funds[$k]->getDateF()){
                //EN COURS
                $funds[$k]->setEtat(FundsApeal::ETAT['EN COURS']);
                if($funds[$k]->getReste() == 0 || $funds[$k]->getReste() < 0){
                    //PAYER
                    $funds[$k]->setEtat(FundsApeal::ETAT['PAYER']);
                }
            }

            //L'appel de charges est en attente
            else if($funds[$k]->getDateD() > $now){
                $funds[$k]->setEtat(FundsApeal::ETAT['ATTENTE']);
            }
            $this->em->persist($funds[$k]);
        }
        
        $this->em->flush();
        
        //ENVOI DES NOTIFICATIONS
        
        //$this->sendNotification($funds, $apealsCreated);
        return $funds;
    }

    public function getImpayes(FundsApeal $fundsApeal)
    {
        $owner = $fundsApeal->getOwner();
        $impayers =  $this->fundsApealRepository
                          ->findBy([
                                "owner" => $owner, 
                                "etat" => "IMPAYER",
                                "type" => $fundsApeal->getType(),
                            ]);
                            
        $montantImpayers = 0;           
        $periodeImpayers = "";      
        foreach ($impayers as $k => $v) {
            if($impayers[$k]->getUuid() !== $fundsApeal->getUuid()){
                $montantImpayers += (float) $impayers[$k]->getReste();
                $periodeImpayers .= ($k+1 == count($impayers))?$impayers[$k]->getPeriode()." ":$impayers[$k]->getPeriode()." et ";
            } 
        } 
        return [
            'montant' => $montantImpayers,
            'periode' => $periodeImpayers,
        ];
    }
    public function getImpayesList(FundsApeal $fundsApeal)
    {
        $impayers =  $this->fundsApealRepository
                          ->findBy([
                            "trustee" => $fundsApeal->getTrustee(), 
                            "owner" => $fundsApeal->getOwner(), 
                            "etat" => "IMPAYER"
                        ]);
                          
        return $impayers;
    }

    public function ceiledVal($amount)
    {
        return round($amount, 0);
    }

    /**
     * Montant total de la catégorie de charge pour le budget courant
     * @param LoadCategory $loadCategory
     * @param Budget $budget
     */
    public function getBudgetV(LoadCategory $loadCategory, Budget $budget)
    {
        return $this->optionBugetRepository
                    ->findTotalBudgetCategory($loadCategory, $budget);
    }

    /**
     * Montant restant de la catégorie de charge sur le budget précédent
     * @param LoadCategory $loadCategory
     * @param Budget $budget
     */
    public function getBudgetR(LoadCategory $loadCategory, Budget $budget)
    {        
        return $this->optionBugetRepository
                    ->findTotalRestantCategory($loadCategory, $budget);     
    }

    /**
     * @return FundsApeal[] 
     */
    public function sendNotification($fundsApeals = null, $apealsCreated = false)
    {
        /* $now = new \DateTime('now');
        // ON RECUPÈRE TOUS LES APPELS DE CHARGES QUI NE SONT PAS EN COURS
        // ET DONT LES PROPRIÉTAIRES PEUVENT RECEVOIR DES NOTIFICATIONS
        $funds = [];
        $check = ($fundsApeals == null)?$this->fundsApealRepository->findAll():$fundsApeals;
        $check =  $this->fundsApealRepository->findAll();
        foreach ($check as $k => $v) {
            if(
                $check[$k]->getEtat() == 'EN COURS' &&
                (
                    $check[$k]->getOwner()->getAutorisationNotif() == 'EMAIL' || 
                    $check[$k]->getOwner()->getAutorisationNotif() == 'SMS & EMAIL'
                 )
                ){
                    $funds[] = $check[$k];
                 }
        }
        
        // ON ENVOIE LA NOTIFICATION SI LA DATE D'ENVOI EST ÉGALE À LA DATE DU JOUR
        // ET SI L'APPEL DE FOND EST EN COURS
        foreach ($funds as $k1 => $v1) {
            $intervalle = "";
            $notifDate = $funds[$k1]->getNotifDate();
            $periodicite = $funds[$k1]->getTrustee()->getCurrentMandate()->getPeriodicite();
            if($periodicite == 'ANNUEL'){
                $intervalle = "+3 month";
            }
            else if($periodicite == 'TRIMESTRIEL'){
                $intervalle = "+1 month";
            }
            else if($periodicite == 'MENSUEL'){
                $intervalle = "+1 week";
            }
            $newNotifDate = $notifDate->modify($intervalle);
            //ENVOI DES NOTIFICATIONS SI LA DATE DU JOUR CORRESPONDS À LA DATE DES NOTIFICATIONS
            //OU À LA CRÉATION DES APPELS DE CHARGES
            if(
                $funds[$k1]->getNotifDate()->format('Y-m-d') == $now->format('Y-m-d') || 
                $apealsCreated
            ){
                $impayers = $this->getImpayes($funds[$k1]);
                $this->syndicMailing->notifFunds($funds[$k1], $impayers);
                $funds[$k1]->setNotifDate($newNotifDate);
                $this->em->persist($funds[$k1]);
            }
        } */
        $this->em->flush();
    }

    public function delay($date, string $intervalle, $periodicite)
    {
        if($periodicite == 'MENSUEL')
        {
            $delay = $date->setDate($date->format('Y'), $date->format('m'), 15);
            $delay = $date->modify($intervalle);
        }
        else if($periodicite == 'TRIMESTRIEL')
        {
            $delay = $date->setDate($date->format('Y'), $date->format('m'), 1);
            $delay = $date->modify($intervalle);
        }
        return $delay ;
    }

    /**
     * Fonction add
     * @param Trustee $trustee
     * @param object $data
     * @return FundsApeal
     */
    public function add(object $data, Trustee $trustee, $agency): Trustee
    {
        $pays = null;
        $trustee
            ->setAgency($agency)
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setPays($pays)
            ->setNom(isset($data->nom) ? $data->nom : null)
            ->setVille(isset($data->ville) ? $data->ville : null)
            ->setCommune(isset($data->commune) ? $data->commune : null)
        ;

        $this->em->persist($trustee);
        return $trustee;
    }

    /**
     * Validation des données
     * @param object $data
     * @throws ExceptionApi
     * @return FundsApeal|null
     */
    public function checkRequirements($data, ?FundsApeal $fundsApeal)
    {
        $agency = null;

        if (isset($data->agency)) {
            
        }
    }
}
