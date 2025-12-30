<?php

namespace App\Manager\Trustee;

use App\Entity\Accounting\Account;
use App\Entity\Accounting\FiscalYear;
use App\Entity\Accounting\Log;
use App\Entity\Accounting\LogNature;
use App\Entity\Admin\Agency;
use App\Utils\TypeVariable;
use App\Entity\Trustee\Trustee;
use App\Entity\Trustee\TypeTantieme;
use App\Entity\Trustee\Tantieme;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
//use App\Mailing\SyndicMailing;
use App\Manager\Extra\UploaderManager;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Accounting\LogNatureRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\CountryRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Extra\FolderRepository;
use App\Repository\Extra\FileRepository;
use DateTime;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TrusteeManager
{
    private $em;
    private $type;
    private $uploaderManager;
    private $trusteeRepository;
    private $fileRepository;
    private $folderRepository;
    private $syndicMailing;
    private $agencyRepository;
    private $countryRepository;
    private $logNatureRepository;
    private $typeTantiemeRepository;
    private $rentalRepository;
    private $homeCoRepository;
    private $tantiemeRepository;
    private $accountRepository;
    private $ownerRepository;
    private $fundsApealRepository;
    /** @var User */
    private $user;
    private $accountingSettingRepository;

    public function __construct(
        EntityManagerInterface $em,
        TypeVariable $type,
        UploaderManager $uploaderManager,
        TrusteeRepository $trusteeRepository,
        AgencyRepository $agencyRepository,
        FileRepository $fileRepository,
        FolderRepository $folderRepository,
        //SyndicMailing $syndicMailing,
        CountryRepository $countryRepository,
        TokenStorageInterface $tokenStorage,
        LogNatureRepository $logNatureRepository,
        TypeTantiemeRepository $typeTantiemeRepository,
        HomeCoRepository $homeCoRepository,
        RentalRepository $rentalRepository,
        TantiemeRepository $tantiemeRepository,
        AccountRepository $accountRepository,
        AccountingSettingRepository $accountingSettingRepository,
        OwnerRepository $ownerRepository,
        FundsApealRepository $fundsApealRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        //$this->syndicMailing = $syndicMailing;
        $this->countryRepository = $countryRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->logNatureRepository = $logNatureRepository;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->rentalRepository = $rentalRepository;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->accountRepository = $accountRepository;
        $this->ownerRepository = $ownerRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->accountingSettingRepository = $accountingSettingRepository;
    }

    /**
     * Liste des Syndics
     * @param array $parameters
     * @return Trustee[]
     */
    public function readAll($agency = null)
    {
        return array_reverse(($agency == null) ?
            $this->trusteeRepository->findAll() :
            $this->trusteeRepository->findByAgency($agency));
    }


    /**
     * Détails d'un syndic
     * @return Trustee
     */
    public function read($trusteeUuid = null)
    {
        return (TypeVariable::is_not_null($trusteeUuid))?$this->trusteeRepository->findOneByUuid($trusteeUuid):null;
    }

    /**
     * Création d'un syndic
     * @param object $data
     * @param Trustee $trustee
     * @return Trustee
     */
    public function create(object $data, $agency)
    {
        $this->checkRequirements($data, null);
        $trustee = new Trustee();

        $this->add($data, $trustee, $agency);
        $this->upload($data, $trustee, $agency);
        $this->em->persist($trustee);

        // Création automatique de l'exercice comptable pour l'année en cours
        $this->createFiscalYear($trustee);
        // Création automatique des journaux comptables par défaut
        $this->createDefaultLogs($trustee);


        $this->em->flush();
        // Envoi de MAIL & SMS
        //$this->syndicMailing->create($trustee);
        return $trustee;
    }

    /**
     * Fonction add
     * @param Trustee $trustee
     * @param object $data
     * @return Trustee
     */
    public function add(object $data, Trustee $trustee, $agency): Trustee
    {
        $pays = null;
        if (isset($data->pays) && $data->pays !== '' && $data->pays !== null && $data->pays !== 'null')  $pays = $this->countryRepository->findOneByUuid($data->pays);
        $trustee
            ->setAgency($agency)
            ->setFolderUuid(isset($data->folderUuid) ? $this->type->text($data->folderUuid) : null)
            ->setPays($pays)
            ->setNom(isset($data->nom) ? $data->nom : null)
            ->setVille(isset($data->ville) ? $data->ville : null)
            ->setCommune(isset($data->commune) ? $data->commune : null)
            ->setLat(isset($data->lat) ? $data->lat : null)
            ->setLng(isset($data->lng) ? $data->lng : null)
            ->setQuartier(isset($data->quartier) ? $data->quartier : null)
            ->setDebutExercice(isset($data->debutExercice) ? $data->debutExercice : null)
            ->setMode(isset($data->mode) ? Trustee::MODE_COTISATION[\strtoupper($data->mode)]: Trustee::MODE_COTISATION['TANTIEME'])
            ->setMontantCotisation(isset($data->cotisation) ? $data->cotisation : null)
            
        ;

        if(isset($data->tantieme)){ 
            $types = $trustee->getTypeTantiemes();
            $newTypes = [];
            $removedTypes = [];
            $removedTypesUuid = [];
            $oldTypes = [];

            foreach ($types as $type) {
                $oldTypes[] = $type->getUuid();
            }

            //Rajouter les nouveaux types de tantièmes
            foreach ($data->tantieme as $tantieme) {
                $typeTantieme = null;
                $typeTantieme = $this->typeTantiemeRepository->findOneByUuid($tantieme);
                if (isset($typeTantieme) && $typeTantieme != null && $typeTantieme instanceof TypeTantieme){ 
                    if(!\in_array($tantieme, $oldTypes)){
                        $trustee->addTypeTantieme($typeTantieme);
                        $newTypes[] = $typeTantieme;
                    }
                }
            }

            //Supprimer les types de tantièmes retirés
            foreach ($oldTypes as $tantieme) {
                $typeTantieme = null;
                $typeTantieme = $this->typeTantiemeRepository->findOneByUuid($tantieme);
                if (isset($typeTantieme) && $typeTantieme != null && $typeTantieme instanceof TypeTantieme){ 
                    if(!\in_array($tantieme, $data->tantieme)){
                        $trustee->removeTypeTantieme($typeTantieme);
                        $removedTypes[] = $typeTantieme;
                        $removedTypesUuid[] = $typeTantieme->getUuid();
                    }
                }
            }

            //Récupérer la liste des lots (homeCo)
            $homeCos = $trustee->getRentals();

            //Supprimer les tantièmes liés aux types de tantièmes retirés
            foreach ($homeCos as $home) {
                foreach ($home->getTantiemes() as $tantieme) {
                    //Si le type du tantième $tantieme est sur la liste des types supprimés
                    if(\in_array($tantieme->getTypeTantieme()->getUuid(), $removedTypesUuid)){
                        //On retire le tantieme de l'appartement
                        $home->removeTantieme($tantieme);
                        //On actualise les objets
                        $this->em->remove($tantieme);
                        $this->em->persist($home); 
                    } 
                }
            }

            //Créer les tantièmes liés aux nouveaux types ajoutés
            foreach ($newTypes as $type) {

                foreach ($homeCos as $home) {
                    $tantieme = new Tantieme;
                        
                    $tantieme
                        ->setTrustee($trustee)
                        ->setAgency($trustee->getAgency())
                        ->setRental($home)
                        //->setHomeCo($home)
                        //->setHomeCo($home)
                        ->setTypeTantieme($type)
                        ->setValeur(0)
                    ;
                    $home
                        ->addTantieme($tantieme);
                    $type
                        ->addTantieme($tantieme);
                    
                    $tantiemes[] = $tantieme;
                    $this->em->persist($home);  
                    $this->em->persist($type);  
                    $this->em->persist($tantieme); 
                    //$this->em->flush();
                }
            }
        }

        if (isset($data->account) && $data->account !== null) {
            $account = is_object($data->account) ? $this->accountRepository->findOneByUuid($data->account->uuid) :
            $this->accountRepository->findOneByUuid($data->account);
            $trustee->setAccount($account);
            $this->createAuxiliaryAccount($trustee, $account, $data->numero);
        }

        $this->em->persist($trustee);
        return $trustee;
    }

    /**
     * Mise à jour d'un syndic
     * @param object $data
     * @param string $trusteeUuid
     * @return Trustee
     */
    public function update($data, string $trusteeUuid, Agency $agency)
    {
        $trustee = $this->trusteeRepository->findOneByUuid($trusteeUuid);
        $this->checkRequirements($data, $trustee);
        if (!$trustee) {
            throw new ExceptionApi(
                'Syndic introuvable.',
                ['msg' => 'Syndic introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $folderUuid = $trustee->getFolder() ? $trustee->getFolder()->getUuid() : null;
        
        $this->add($data, $trustee, $agency);
        $this->upload($data, $trustee, $agency);
     
        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du syndic
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du syndic
                $this->deleteFolder($trustee, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au syndic
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $trustee->setFolderUuid($data->folderUuid);
                }
            }
        }
      
        $this->em->persist($trustee);
        $this->em->flush();
        
        $this->uploaderManager->renameFolder($trustee, $trustee->getNom());
        return $trustee;
    }


    /**
     * Suppression d'un syndic
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        $trustee = $this->trusteeRepository->findOneByUuid($uuid);
        if (!$trustee) {
            throw new ExceptionApi(
                'Syndic introuvable.',
                ['msg' => 'Syndic introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!$trustee->getIsDelete()) {
            throw new ExceptionApi(
                'Impossible de supprimer ce syndic.',
                ['msg' => 'Impossible de supprimer ce syndic.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $code = $trustee->getCode();

        $this->em->remove($trustee);
        $this->em->flush();
        return $code;
    }

    /**
     * Upload de fichier
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset($data->files)) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Supprimer une fichier
     * @param Trustee $trustee
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Trustee $trustee, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $trustee->setFolder(null);
        } else {
            $trustee->setFolderUuid($folderUuid);
        }
    }

    public function createAuxiliaryAccount(Trustee $trustee, Account $parent, $customNumber) {
        $numero =  $this->genererNumero($this->user->getAgency(), $customNumber);
        $auxiliary = $this->accountRepository->findOneBy([
            'agency' => $this->user->getAgency(),
            'numero' => $numero
        ]) ? $this->accountRepository->findOneBy([
            'agency' => $this->user->getAgency(),
            'numero' => $numero
        ]) : new Account();

        $auxiliary->setAgency($this->user->getAgency())
            ->setIsAuxiliary(true)
            ->setLibelle($trustee->getNom())
            ->setClasseParent($parent)
            ->setModel($parent->getModel())
            ->setBaseNumero($customNumber)
            ->setNumero($numero)
            ->setTrustee($trustee)
            ->setEtat(EntityHelper::ETAT['ACTIF'])
        ;

        $this->em->persist($auxiliary);
    }

    public function addPaddingToCode(string $code, int $maxLength = 6): string {
        $codeLength = strlen($code);
        if ($codeLength >= $maxLength) {
            return $code; // code is already at or above the desired length
        }

        $paddingLength = $maxLength - $codeLength;
        $padding = str_repeat('0', $paddingLength); // add '0' padding

        return $code . $padding;
    }

    public function genererNumero(Agency $agency, $numero) {

        $accountingSetting = $this->accountingSettingRepository->findByAgency($agency);

        $settings =  (count($accountingSetting) > 0) ? $accountingSetting[0] : null;

        $accountLength = $settings ? $settings->getGeneralAccountLength() : 6;

        return $numero = $this->addPaddingToCode($numero, $accountLength);
    }

    /**
     * Statitstiques des appels de fonds par année et par syndic
     * @param string $trusteeUuid
     * @param string $year
     * @return array
     */
    public function fundsApealsStats(string $trusteeUuid, string $year)
    {
        $trustee = $this->trusteeRepository->findOneByUuid($trusteeUuid);
        
        if (!$trustee) {
            throw new ExceptionApi('Syndic introuvable.');
        }

        $data = [];
        $periodes = [];

        $owners = $this->ownerRepository
                       ->findBy(['trustee' => $trustee]);
                       
        foreach ($owners as $owner) {
            $owner_stat['owner'] = [
                'id' => $owner->getId(),
                'uuid' => $owner->getUuid(),
                'nom' => $owner->getNom()
            ];

            $totalEmis = 0;
            $totalEncaisser = 0;
            $totalReste = 0;

            foreach ($owner->getFundsApeals() as $fund) {
                if(isset($year)){
                    if((int) $year == $fund->getAnnee()){
                        $totalEmis += $fund->getMontant();
                        $totalEncaisser += $fund->getPayer();
                        $totalReste += $fund->getReste();
                        $libelle = ($fund->getType() === 'GENERAL')?$fund->getPeriode():explode(' - ', $fund->getLibelle())[0];
                        $periodes[] = $libelle;

                        $owner_stat['charges'][$libelle] = [
                            'emis' => $fund->getMontant(),
                            'encaisser' => $fund->getPayer(),
                            'reste' => $fund->getReste()
                        ];
                    }
                } else {
                        $totalEmis += $fund->getMontant();
                        $totalEncaisser += $fund->getPayer();
                        $totalReste += $fund->getReste();
                        $libelle = ($fund->getType() === 'GENERAL')?$fund->getPeriode():explode(' - ', $fund->getLibelle())[0];
                        $periodes[] = $libelle;

                        $owner_stat['charges'][$libelle] = [
                            'emis' => $fund->getMontant(),
                            'encaisser' => $fund->getPayer(),
                            'reste' => $fund->getReste()
                        ];
                }
                
            }
            $owner_stat['charges']['TOTAL'] = [
                'owner' => 'TOTAL',
                'emis' => $totalEmis,
                'encaisser' => $totalEncaisser,
                'reste' => $totalReste
            ];

            $data[] = $owner_stat;
        }

        $total = [
            'owner' => [
                'id' => 0,
                'uuid' => 0,
                'nom' => 'TOTAL'
            ],
            'charges' => []
        ];

        $cleanedPeriodes = $this->removeDuplicates($periodes);

        $data2 = [];
        foreach ($data as $key => $value) {
           $stat = [
                'owner' => $value['owner']
           ];
           $charges = [];
           foreach ($value['charges'] as $k => $v) {
                $charges[] = [
                    'periode' => $k,
                    'nom' => $value['owner']['nom'],
                    'emis' => $v['emis'],
                    'encaisser' => $v['encaisser'],
                    'reste' => $v['reste'],
                ]; 
           }
           $stat['charges'] = $charges;
           $data2[] = $stat;
        } 

        foreach ($cleanedPeriodes as $periode) {
            $emis = 0;
            $encaisser = 0;
            $reste = 0;

            foreach ($data2 as $stat) {
                foreach ($stat['charges'] as $key => $value) {
                    if($value['periode'] === $periode){
                        $emis += $value['emis'];
                        $encaisser += $value['encaisser'];
                        $reste += $value['reste'];
                    }
                }
            }

            $total['charges'][] = [
                    'periode' => $periode,
                    'nom' => 'TOTAL',
                    'emis' => $emis,
                    'encaisser' => $encaisser,
                    'reste' => $reste
            ];
        } 

        $totalEmis = 0;
        $totalEncaisser = 0;
        $totalReste = 0;
        
        foreach ($total['charges'] as $k => $v) {
            $totalEmis += $v['emis'];
            $totalEncaisser += $v['encaisser'];
            $totalReste += $v['reste']; 
        }

        $total['charges'][] = [
            'periode' => 'TOTAL',
            'nom' => 'TOTAL',
            'emis' => $totalEmis,
            'encaisser' => $totalEncaisser,
            'reste' => $totalReste
        ];

        $data2[] = $total;
        return ['periode' => $cleanedPeriodes, 'stats' => $data2];
    }

    public function removeDuplicates(array $periodes): array {
        // Supprimer les doublons en préservant l'ordre d'origine
        $uniquePeriodes = array_values(array_unique($periodes));
        
        return $uniquePeriodes;
    }

    /**
     * Validation des données
     * @param object $data
     * @throws ExceptionApi
     * @return Trustee|null
     */
    public function checkRequirements($data, ?Trustee $trustee)
    {
        $agency = null;

        if (isset($data->agency)) {
            $agency = $this->agencyRepository
                ->findOneByUuid($data->agency);
            if (!TypeVariable::is_not_null($agency)) {
                throw new ExceptionApi(
                    'Agence introuvable',
                    ['msg' => 'Agence introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if (isset($data->syndic)) {
            $trustee = $this->trusteeRepository
                ->findOneByUuid($data->syndic);
            if (!TypeVariable::is_not_null($trustee)) {
                throw new ExceptionApi(
                    'Syndic non introuvable',
                    ['msg' => 'Syndic non introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if (!isset($data->nom)) {
            throw new ExceptionApi(
                'nom de syndic non defini',
                ['msg' => 'nom de syndic non defini.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!isset($data->pays)) {
            throw new ExceptionApi(
                'pays non defini',
                ['msg' => 'pays non defini.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!isset($data->ville)) {
            throw new ExceptionApi(
                'ville non definie',
                ['msg' => 'ville non definie.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!isset($data->commune)) {
            throw new ExceptionApi(
                'commune non definie',
                ['msg' => 'commune non definie.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!isset($data->debutExercice)) {
            throw new ExceptionApi(
                'Mois de debut d\'exercice comptable non defini',
                ['msg' => 'Mois de debut d\'exercice comptable non defini.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }


        $pays = $this->countryRepository->findOneByUuid($data->pays);

        if (!isset($trustee)) {
            $check = $this->trusteeRepository
                      ->findBy(
                         ['nom' => $data->nom, 'pays' => $pays, 'ville' => $data->ville, 'commune' => $data->commune, 'quartier' => $data->quartier]
                      );
            if(isset($check) && $check != [] && $check != null) {
                throw new ExceptionApi(
                    'Un syndic avec les mêmes informations existe déjà',
                    ['msg' => 'Un syndic avec les mêmes informations existe déjà.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }

    public function createFiscalYear(Trustee $trustee)
    {
        $agency = $trustee->getAgency();
        // $monthInNumber = DateTime::createFromFormat("F", $trustee->getDebutExercice())->format("m");
        $dateD = '01-' . $trustee->getDebutExercice() . '-' . date('Y') . '';
        $dateF = '01-' . $trustee->getDebutExercice() . '-' . date('Y', strtotime('+1 year')) . '';
        $fiscal =  new FiscalYear();

        $fiscal->setMois($trustee->getDebutExercice())
            ->setDateD(new DateTime($dateD))
            ->setDateF(new DateTime($dateF))
            ->setTrustee($trustee)
            ->setAgency($agency);

        $this->em->persist($fiscal);
    }

    public function createDefaultLogs(Trustee $trustee)
    {
        $journalAchats =  new Log();
        $journalVentes =  new Log();
        $journalTresorerie =  new Log();
        $journalNotesFrais =  new Log();

        $nature = $this->autoCreateLogNature($trustee, 'Achats');

        $journalAchats->setCode('AC')
            ->setLibelle('Achats')
            ->setNature($nature)
            ->setTrustee($trustee)
            ->setAgency($trustee->getAgency());

        $this->em->persist($journalAchats);

        $nature = $this->autoCreateLogNature($trustee, 'Ventes');

        $journalVentes->setCode('VE')
            ->setLibelle('Ventes')
            ->setNature($nature)
            ->setTrustee($trustee)
            ->setAgency($trustee->getAgency());

        $this->em->persist($journalVentes);

        $nature = $this->autoCreateLogNature($trustee, 'Trésorerie');

        $journalTresorerie->setCode('TR')
            ->setLibelle('Trésorerie')
            ->setNature($nature)
            ->setTrustee($trustee)
            ->setAgency($trustee->getAgency());

        $this->em->persist($journalTresorerie);

        $nature = $this->autoCreateLogNature($trustee, 'Notes de frais (dépenses)');

        $journalNotesFrais->setCode('NF')
            ->setLibelle('Notes de frais (dépenses)')
            ->setNature($nature)
            ->setTrustee($trustee)
            ->setAgency($trustee->getAgency());

        $this->em->persist($journalNotesFrais);
    }

    public function autoCreateLogNature(Trustee $trustee, $libelle)
    {
        $nature = $this->logNatureRepository->findOneByLibelle($libelle);

        if (!$nature) {
            $nature =  new LogNature();
            $nature->setLibelle($libelle)
                ->setCode(strtoupper(substr($libelle, 0, 2)))
                ->setAgency($trustee->getAgency());

            $this->em->persist($nature);
            // $this->em->flush();
        }

        return $nature;
    }
}
