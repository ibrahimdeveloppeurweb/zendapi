<?php

namespace App\Command;

use App\Sms\TenantSms;
use App\Entity\Client\Contract;
use App\Entity\Client\Notice;
use App\Manager\Extra\GenerationManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\ContractRepository;
use App\Utils\Constants;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use App\Helpers\DateHelper;

class CommandCustomNotice extends Command
{
    private $em;
    public $trimestres;
    public $trimestresP;
    public $tenantSms;
    public $noticeRepository;
    private $agencyRepository;
    private $generationManager;
    private $settingRepository;
    private $contractRepository;
    private int $generationDate;
    protected static $defaultName = 'z:g:nt';
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        GenerationManager $generationManager,
        ContractRepository $contractRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->tenantSms = $tenantSms;
        $this->noticeRepository = $noticeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->generationManager = $generationManager;
        $this->contractRepository = $contractRepository;
        $this->generationDate = 25;//ON CONFIGURE LE 25 DU MOIS COMME LA DATE À LAQUELLE LA COMMANDE DOIT S'EXÉCUTER
        $year = DateHelper::YEAR(new \DateTime('now'));
        $this->trimestres = ['1' => 'Janvier à Mars', '2' => 'Avril à Juin', '3' => 'Juillet à Septembre', '4' => 'Octobre à Decembre'];
        $this->trimestresP = ['1' => 'Janvier à Mars '.$year, '2' => 'Avril à Juin '.$year, '3' => 'Juillet à Septembre '.$year, '4' => 'Octobre à Decembre '.$year];
    }

    protected function configure(): void
    {
        // ...
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return integer
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Génération optimisée des avis...");
        //$this->command();
        $this->command_2();
        $output->writeln("La génération optimisée des avis s'est déroulée avec succès.");
        return Command::SUCCESS;
    }

    public function dateLast()
    {
        /** @var Setting $setting */
        $setting = $this->settingRepository->findDateGLast();
        $dateLast = new \DateTime(date($setting->getDateG(). '-'  . 'm-Y'));
        return $dateLast;
    }

    public function checkNoticeExist($contract, $generationPeriod)
    {
        $libelle = "Avis d'écheance du mois de ".$generationPeriod;
        //$libelle = "Avis d'écheance du mois de septembre 2023";
        
        $notices = $this->noticeRepository->findBy(
                        [
                            'contract' => $contract, 
                            'libelle' => $libelle 
                        ], 
                        ['id' => 'DESC']);
                        
        return ($notices == [])?false:true;
    }

    public function command()
    {
        dump('---------------------------------');
        dump('---- start notice generation ----');
        dump('---------------------------------');
        //COMMANDE EXECUTÉE CHAQUE 25 DE MOIS ? OU CHAQUE JOUR (CHAQUE JOUR DEFINI POUR LA GÉNÉRATION)

        // ON INITIALISE LES VARIABLES
        $agency = null;
        $dateLast = null;
        
        $generationD = (new \DateTime('now'))->modify('+1 month');
        $period = DateHelper::MONTH_YEAR($generationD);
        
        /* 
        $beforeConsoPeriod = DateHelper::MONTH_YEAR((new \DateTime($generationDate))->modify('+1 month'));
        $afterConsoPeriod = DateHelper::MONTH_YEAR(new \DateTime($generationDate)); 
        */
        
        // ON GÉNÈRE LES AVIS DE TOUTES LES AGENCES ($agence = null) OU D'UNE AGENCE EN PARTICULIER ($agence !== null)
        //$agency = $this->agencyRepository->find(9);
        
        // ON RÉCUPÈRE LA DERNIÈRE DATE DE GÉNÉRATION
        $dateLast = $this->dateLast();

        // ON RÉCUPÈRE LES FACTURES IMPAYÉES
        $invoices = \json_decode(json_encode($this->generationManager->checkInvoiceImpaye($agency)));
        // ON PARCOURS LES FACTURES AFIN DE GÉNÉRER LES AVIS
        foreach ($invoices as $item) {
            
            // ON INITIALISE LES VARIABLES
            $dateG = null;
            $dateLast = null;
            $avisLast = null;
            $dateL = null;
            $dateTime = null;
            $contract = null;
            $agency = null;

            //ON RÉCUPÈRE LE CONTRAT LIÉ À LA FACTURE
            /** @var Contract $contract */
            $contract = $this->contractRepository->findOneByUuid($item->contract);
            //ON RÉCUPÈRE L'AGENCE
            $agency = $contract->getAgency();

            //SI LA GÉNÉRATION DE L'AVIS POUR LA PÉRIODE DONNÉE N'A PAS ENCORE ÉTÉ EFFECTUÉE
            if(!$this->checkNoticeExist($contract, $period)){
                dump($agency->getNom(). ' - L\'avis de '. $contract->getTenant()->getNom() .' de '. $period .' n\'existe pas encore');
                //continue;
                //ON RECUPÈRE LA DATE À LAQUELLE LE DERNIER AVIS ECHEANCE A ÉTÉ GÉNÉRÉ
                /** @var \DateTime $avisLast */
                $avisLast = $this->noticeRepository->findLastNoticeDate($contract, $agency);

                //ON DETERMINE LA DATE LIMITE DE PAIEMENT DU LOYER À PARTIR DE LA DATE LIMITE DEFINIE DANS LE CONTRAT
                // ET À PARTIR DU MOIS ET DE L'ANNÉE COURANTS
                $dateL = new \DateTime((new \DateTime('now'))->format($contract->getLimite() . "-m-Y"));
                
                //ON COMPARE dateLast À LA DATE LIMITE DE PAIEMENT dateL
                // SI dateLast EST SUPÉRIEUR à dateL
                if($dateLast > $dateL){
                    //S'IL Y A DÉJÀ AU MOINS UN AVIS
                    if($avisLast){
                        $dateG = ($dateLast > $avisLast) ? $dateL->modify('+1 month') : $dateL;
                    } 
                    //S'IL N'Y EN A PAS
                    else {
                        $dateG = $dateL->modify('+1 month');
                    }
                } 
                // SI dateLast N'EST PAS SUPÉRIEUR à dateL
                else {
                    //SI dateLast N'EST PAS SUPÉRIEURE À dateL
                    $dateG = $dateL;
                    
                }

                $dateTime = ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER']) ? 
                            new \DateTime('now') : 
                            new \DateTime('01' . '-' . $dateG->format('m-Y'));
                $dateTime->modify('+1 month');                
                switch ($contract->getPeriodicite()) {
                    case Contract::PERIODICITE['JOURNALIER'] || Contract::PERIODICITE['MENSUEL']:
                        $this->generationManager->avisN($item, $dateTime, 'AUTO', $contract, $agency);
                        $this->em->flush();
                        //dump($agency->getNom(). ' - L\'avis de '. $contract->getTenant()->getNom() .' de '. $period .' a été généré');
                        break;
                    
                    case Contract::PERIODICITE['TRIMESTRIEL']:
                        # code...
                        break;
                    
                    case Contract::PERIODICITE['SEMESTRIEL']:
                        # code...
                        break;
                    
                    case Contract::PERIODICITE['ANNUEL']:
                        # code...
                        break;
                    
                    default:
                        # code...
                        break;
                }
            }
            else {
                dump($agency->getNom(). ' - L\'avis de ' .$contract->getTenant()->getNom(). ' de ' .$period. ' existe déjà');
                //continue;
            } 
        }
        dump('-------------------------------');
        dump('---- end notice generation ----');
        dump('-------------------------------');
    }

    public function newPeriod($oldTrimestre, $index)
    {
        $y = DateHelper::YEAR(new \DateTime('now'));
        return ($oldTrimestre === 'Octobre à Decembre '.$y)?'Janvier à Mars '.DateHelper::YEAR($y->modify('+1 year')):$this->trimestres[$index+1].' '.$y;
    }

    public function newYear($oldTrimestre)
    {
        $y = DateHelper::YEAR(new \DateTime('now'));
        return ($oldTrimestre === 'Octobre à Decembre '.$y)?DateHelper::YEAR($y->modify('+1 year')):$y;
    }

    public function command_2()
    {
        dump('-------------------------------------------');
        dump('---- start trimestre notice generation ----');
        dump('-------------------------------------------');

        // ON INITIALISE LES VARIABLES
        $agency = null;
        $dateLast = null;
        
        /* $generationD = (new \DateTime('now'))->modify('+1 month');
        $period = DateHelper::MONTH_YEAR($generationD); */
        
        // ON RÉCUPÈRE LA LISTE DES CONTRATS ACTIFS POUR LES LOYERS TRIMETRIELS

        $contracts = $this->contracts(102, null);
                                  
        // POUR CHAQUE CONTRAT TRIMETRIEL
        $i = 1;
        foreach ($contracts as $contract) {
            $period = '';
            $index = null;
            $y = null;
            // ON RECUPÈRE LE DERNIER AVIS TRIMESTRIEL GÉNÉRÉ POUR CE CONTRAT
            $n = $this->noticeRepository
                      ->findBy([
                      'contract' => $contract,
                      'type' => Notice::TYPE['TRIMESTRIEL']
                      ], ['id' => 'DESC']);

            $lastNotice = (count($n) > 0)?$n[0]:null;

            if($lastNotice === null){
                $period = 'Janvier à Mars 2024';
                $index = "1";
                $y = "2024";
            }else{
                $index = array_search($lastNotice->getPeriode(), $this->trimestresP);
                $period = $this->newPeriod($lastNotice->getPeriode(), $index);
                $y = $this->newYear($lastNotice->getPeriode());
            }
            dump($i);
            $this->generationManager->avisT($period, $contract, $contract->getAgency(), $index, $y);
            $i++;
        }

        dump('-------------------------------');
        dump('---- end notice generation ----');
        dump('-------------------------------');
    }

    /**
     * Récupération de la liste des contrats
     * @param int $include (id des agences à prendre en compte)
     * @param int $exclude (id des agences à exclure)
     */
    public function contracts($include=null, $exclude=null)
    {
        $parsedContracts = [];

        $contracts = $this->contractRepository
                          ->findBy([
                                'periodicite' => 'TRIMESTRIEL',
                                'etat' => 'ACTIF'
                          ]);
        // ON INCLU SEULEMENT UNE OU PLUSIEURS AGENCES DANS LA GÉNÉRATION DES AVIS
        if($include){
            if (is_int($include)) {
                $agency = $this->agencyRepository->findOneById($include);
                $parsedContracts = $this->contractRepository
                                        ->findBy([
                                            'periodicite' => 'TRIMESTRIEL',
                                            'etat' => 'ACTIF',
                                            'agency' => $agency,
                                        ]);
            }
            if (is_array($include)) {
                foreach ($contracts as $contract) {
                    if(\in_array($contract->getAgency()->getId(), $include)) $parsedContracts[] = $contract;
                }
            }
        }
        // ON EXCLU UNE OU PLUSIEURS AGENCES
        if($exclude){
            $excludes = [];
            if (is_int($exclude)) {
                $excludes[] = $exclude;
            }

            if (is_array($exclude)) {
                $excludes = $exclude;
            }

            foreach ($contracts as $contract) {
                if(!\in_array($contract->getAgency()->getId(), $excludes)) $parsedContracts[] = $contract;
            }
        }

        if(!$include && !$exclude){
            $parsedContracts = $contracts;
        }

        dump('a-2', count($parsedContracts));
        return $parsedContracts;
    }

    public function hook($contracts, $agencyId)
    {
        $parsedContracts = [];

        $agency = $this->agencyRepository->findOneById($agencyId);
        foreach ($contracts as $contract) {
            if($contract->getAgency() !== $agency) $parsedContracts[] = $contract;
        }
        return $parsedContracts;
    }
}