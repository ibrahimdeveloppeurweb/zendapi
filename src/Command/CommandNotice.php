<?php

namespace App\Command;

use App\Sms\TenantSms;
use App\Entity\Client\Contract;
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


class CommandNotice extends Command
{
    private $em;
    public $tenantSms;
    public $noticeRepository;
    private $agencyRepository;
    private $generationManager;
    private $settingRepository;
    private $contractRepository;
    protected static $defaultName = 'z:g:n';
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
        $output->writeln("Génération des avis...");
        $this->command();
        $output->writeln("La génération des avis s'est déroulé avec succès.");
        return Command::SUCCESS;
    }

    public function command()
    {
        // $agency = $this->agencyRepository->find(51);
        /**
         * Verifions letat de toutes la facture
         * recuperons tous les factures impayes
         */
        /** @var Setting $setting */
        $setting = $this->settingRepository->findDateGLast();//Derniere date de generation du mois
        $dateLast = new \DateTime(date($setting->getDateG(). '-'  . 'm-Y'));
        // $invoices = \json_decode(json_encode($this->generationManager->checkInvoiceImpaye($agency)));
        $invoices = \json_decode(json_encode($this->generationManager->checkInvoiceImpaye(null)));
        
        foreach ($invoices as $item) {
            /** @var Contract $contract */
            $contract = $this->contractRepository->findOneByUuid($item->contract);
            $agency = $contract->getAgency();
            /** @var \DateTime $avisLast */
            $avisLast = $this->noticeRepository->findLastNoticeDate($contract, $agency); // Recupere la date du dernier avis echeance genere pour un contract
            $dateL = new \DateTime((new \DateTime('now'))->format($contract->getLimite() . "-m-Y")); //Date limite de paiement du loyer dans le contrat

            /**
             * La date "dateLast" correspond a la derniere date a laquelle la tâche cron devais passer a fin de
             * générer les derniers avis d'echeance pour le mois courant
             */
            // Ici on verifie si cette date est supperieur a la date limite de paiement defini selon le contrat du locataire
            if($dateLast > $dateL){
                // Ici on verifie s'il deja eu au moins un avis d'echeance genere pour ce contrat
                if($avisLast){
                    $dateG = ($dateLast > $avisLast) ? $dateL->modify('+1 month') : $dateL;
                    // $dateG = ($dateLast > $avisLast) ? $dateL : $dateL;
                    // if($dateLast > $avisLast) {
                    //     $dateG = $dateL->modify('+1 month');
                    //     dump('Superieur | Last: ' . $dateLast->format('d-m-Y') . ' | Limit: ' . $dateL->format('d-m-Y'). ' | Avis: ' . $avisLast->format('d-m-Y'). ' | New: ' . $dateG->format('d-m-Y'));
                    // } else {
                    //     $dateG = $dateL;
                    //     dump('Inferieur | Last: ' . $dateLast->format('d-m-Y') . ' | Limit: ' . $dateL->format('d-m-Y'). ' | Avis: ' . $avisLast->format('d-m-Y'). ' | New: ' . $dateG->format('d-m-Y') . ' | Contrat: '. $contract->getId());
                    // }
                } else {
                    $dateG = $dateL->modify('+1 month');
                    // $dateG = $dateL;
                    // dump('Avis last: ' . $contract->getId(). ' | New: ' . $dateG->format('d-m-Y'));
                }
            } else {
                $dateG = $dateL;
            }
            // dump('Date G =>' . $dateG->format('d-m-Y'));
            $date = ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER']) ? new \DateTime('now') : new \DateTime('01' . '-' . $dateG->format('m-Y'));
            //Ajouter les avis d'echeance
            if ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']) {
                // $this->generationManager->avis($item, $date, 'AUTO', $contract, $agency);
                $this->em->flush();
            } else if(
                $contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] ||
                $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL'] ||
                $contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']
            ) {
                // $date = $date->modify('-1 month');
                // for ($i=1; $i <= Constants::PERIODICITE[$contract->getPeriodicite()]; $i++) {
                //     $date = $date->modify('+1 month');
                //     //On doit enregistrer une ligne de Notice
                //     //Mais plusieurs lignes de d'option dans lequels seront mises les different mois le loyer de l'avis

                //     $this->generationManager->avis($item, $date, 'AUTO', $contract, $agency);
                //     $this->em->flush();
                //     // dump("Date debut: " . $date->format('d-m-Y') . " | Nbr mois: " . Constants::PERIODICITE[$contract->getPeriodicite()] . " | ID: " . $contract->getId());
                // }
            }
        }

        dd("FIN");
    }
}
