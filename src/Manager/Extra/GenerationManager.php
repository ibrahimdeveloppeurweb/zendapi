<?php

namespace App\Manager\Extra;

use App\Sms\TenantSms;
use App\Utils\Constants;
use App\Utils\TypeVariable;
use App\Entity\Client\Rent;
use App\Helpers\DateHelper;
use App\Entity\Admin\Agency;
use App\Entity\Client\Notice;
use App\Entity\Client\Invoice;
use App\Mailing\TenantMailing;
use App\Entity\Client\Contract;
use App\Entity\Client\OptionNotice;
use App\Entity\Client\Penality;
use App\Exception\ExceptionApi;
use App\Manager\Client\RentManager;
use App\Manager\Client\NoticeManager;
use App\Manager\Client\InvoiceManager;
use App\Manager\Client\ContractManager;
use App\Manager\Client\OldRentManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\OptionNoticeRepository;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\Common\Collections\ArrayCollection;

class GenerationManager
{
    private $em;
    private $constant;
    public $tenantSms;
    private $rentManager;
    private $tenantMailing;
    private $noticeManager;
    private $rentRepository;
    private $invoiceManager;
    private $contractManager;
    private $noticeRepository;
    private $agencyRepository;
    private $invoiceRepository;
    private $contractRepository;
    private $optionNoticeRepository;
    private $oldRentManager;
    public function __construct(
        Constants $constant,
        TenantSms $tenantSms,
        RentManager $rentManager,
        EntityManagerInterface $em,
        TenantMailing $tenantMailing,
        NoticeManager $noticeManager,
        RentRepository $rentRepository,
        InvoiceManager $invoiceManager,
        ContractManager $contractManager,
        NoticeRepository $noticeRepository,
        AgencyRepository $agencyRepository,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository,
        OptionNoticeRepository $optionNoticeRepository,
        OldRentManager $oldRentManager
    ) {
        $this->em = $em;
        $this->constant = $constant;
        $this->tenantSms = $tenantSms;
        $this->rentManager = $rentManager;
        $this->tenantMailing = $tenantMailing;
        $this->noticeManager = $noticeManager;
        $this->invoiceManager = $invoiceManager;
        $this->rentRepository = $rentRepository;
        $this->contractManager = $contractManager;
        $this->agencyRepository = $agencyRepository;
        $this->noticeRepository = $noticeRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
        $this->optionNoticeRepository = $optionNoticeRepository;
        $this->oldRentManager = $oldRentManager;
    }

    /**
     * @param Agency $agency
     * @param object|null $data
     * @throws ExceptionApi
     * @return void
     */
    public function notice(?object $data, Agency $agency)
    {
        /** @var ArrayCollection $datas */
        $datas = [];
        $ceMois = new \DateTime((new \DateTime('now'))->format('Y-m'));
        $invoices = \json_decode(json_encode($this->checkInvoiceImpaye($agency)));
        foreach ($invoices as $item) {
            /** @var Contract $contract */
            $contract = $this->contractRepository->findOneByUuid($item->contract);
            $agency = $contract->getAgency();
            if (isset($data)) {
                if ($data->periodicite === 'MENSUEL') {
                    $date = ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER']) ? new \DateTime('now') : new \DateTime('01' . '-' . (new \DateTime('now'))->format('m-Y'));
                    //Verifier si la periodicite est de type JOURNALIER ou JOURNALIER
                    if($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE[$data->periodicite]) {
                        if(new \DateTime($data->mois) <= $ceMois) {
                            $this->avis($item, $date, 'MANUEL', $contract, $agency);
                        } else {
                            throw new ExceptionApi("Vous ne pouvez pas encore générer un avis d'écheance pour le ". DateHelper::MONTH_FR[(new \DateTime($data->mois))->format('F')] . " " . (new \DateTime($data->mois))->format('Y'),
                                ['msg' => "Vous ne pouvez pas encore générer un avis d'écheance pour le ". DateHelper::MONTH_FR[(new \DateTime($data->mois))->format('F')] . " " . (new \DateTime($data->mois))->format('Y')], Response::HTTP_UNPROCESSABLE_ENTITY);
                        }
                    }
                } else {
                    //Verifier si la periodicite est de type TRIMESTRIEL / SEMESTRIEL / ANNUEL
                    if($contract->getPeriodicite() === Contract::PERIODICITE[$data->periodicite]) {
                        $now = new \DateTime('now');
                        $now->setDate($now->format('Y'), $data->mois, 01);
                        $month = new \DateTime($now->format('Y-m-d'));
                        
                        // $month = (new \DateTime($data->mois))->modify('-1 month');
                        for ($i=1; $i <= Constants::PERIODICITE[$data->periodicite]; $i++) {

                            $date = $month->modify('+1 month');
                            $this->avis($item, $date, 'MANUEL', $contract, $agency);
                        }
                    }
                }
            }
        }
        $this->em->flush();
        return $datas;
    }

    /**
     * @param Agency $agency
     * @return Contract[]
     */
    protected function rent(Agency $agency)
    {
        //recuperons tous les contrats actifs en fonction de l'agence
        $contrats = $this->contractRepository->findByAgencyActif($agency);
        foreach ($contrats as $contrat) {
            $data = new \stdClass;
            $data->contract = $contrat->getUuid();
            $date = (new \DateTime())->format("Y-m");
            $dateNow = new \DateTime($date . "-01");
            $nbMois = $contrat->getMonthGenerate();
            $dateNext = null;
            $dateLimit = (new \DateTime((new \DateTime())->format("Y") . "-" . (new \DateTime())->format("m") . "-01"))->modify('+' . $nbMois . ' month');

            //recuperons le date du dernier loyer genere
            $lastRent = $this->rentRepository->findOneBy(['contract' => $contrat, 'type' => Rent::TYPE['LOYER']], ['date' => 'DESC']);
            //au moins un loyer existe
            $dateNext = ($lastRent !== null && $lastRent->getDate() !== null) ? (new \DateTime($lastRent->getDate()->format("Y-m-01")))->modify('+' . $nbMois . ' month') : (new \DateTime($contrat->getDateEntr()->format("Y-m-01")))->modify('+' . $contrat->getAvance() . ' month');

            //generons les loyers
            if ($dateNext <= $dateNow) {
                do {
                    //La date du prochain loyer a generer est inferieur a la date du jour
                    //il a donc plusieurs loyer a generer
                    if ($dateNext <= $dateNow) {
                        $data->rents = [];
                        $rent = new \stdClass;
                        $rent->mois = $dateNext->format("Y-m-d");
                        $rent->total = $contrat->getLoyer() + $contrat->getCharge();
                        $rent->loyer = $contrat->getLoyer();
                        $rent->charge = $contrat->getCharge();
                        $data->rents[] = $rent;
                        $this->rentManager->generate($data, $contrat->getAgency(), Invoice::MODE['AUTO']);
                    } else {
                        $check = $this->rentRepository->findOneBy(
                            ['contract' => $contrat, 'type' => Rent::TYPE['LOYER'], 'date' => new \DateTime($dateNext->format("Y-m-d"))],
                            ['date' => 'DESC']
                        );
                        if (!$check) {
                            $rent = new \stdClass;
                            $rent->mois = $dateNext->format("Y-m-d");
                            $rent->total = $contrat->getLoyer() + $contrat->getCharge();
                            $rent->loyer = $contrat->getLoyer();
                            $rent->charge = $contrat->getCharge();
                            $data->rents[] = $rent;
                            $this->rentManager->generate($data, $contrat->getAgency(), Invoice::MODE['AUTO']);
                        }
                    }

                    $dateNext->modify('+1 month');
                } while ($dateNext <= $dateLimit && $dateNext < $contrat->getDateFin());
            }
        }
        return $contrats;
    }

    /**
     * @param Agency $agency
     * @return void
     */
    public function penality(Agency $agency)
    {
        //verifions si la date echeance des factures de loyer impayés
        $factures = $this->invoiceRepository->findBy([
            'agency' => $agency, 'type' => Invoice::TYPE['LOYER'], 'etat' => Invoice::ETAT['IMPAYE']
        ]);
        foreach ($factures as $facture) {
            /** @var Contract $contract */
            $contract = $facture->getContract();
            if ($contract !== null && $contract->getEtat() === CONTRACT::ETAT["ACTIF"]) {
                $rent = $facture->getRent();
                if ($rent == null) {
                    continue;
                }
                $data = \json_decode(json_encode([
                    'mois' => $rent->getDate()->format('d-m-Y'),
                    'charge' => $contract->getCharge(),
                    'loyer' => $contract->getLoyer(),
                    'total' => $contract->getMontantPenality()
                ]));
                $penality = new Penality();
                $penality->setMois($rent->getDate());
                $penality->setMontant($contract->getMontantPenality());
                $penality->setRent($rent);
                $penality->setInvoice($facture);
                $penality->setAgency($contract->getAgency());
                $this->invoiceManager->createByPenality($contract->getAgency(), $penality, $contract, $data);
                $this->em->persist($penality);
                $this->em->flush();
            }
        }
        return $factures;
    }

    /**
     * @param Agency|null $agency
     * @return array
     */
    public function checkInvoiceImpaye(?Agency $agency): array
    {
        $data = [];
        //verifions si la date d'écheance des factures en attente de paiement est valide
        /** @var Contract[] $contracts */
        $contracts = $this->contractRepository->findByAgencyActif($agency);
        $i = 0;
        foreach ($contracts as $key => $contract) {
            // if ($i <= 250) {
                $tabs[$key]['contract'] = $contract->getUuid();
                $tabs[$key]['invoices'] = [];
                // listes des factures non solde en fonction d'un contrat
                $invoices = $this->invoiceRepository->findByContratTypeRent($contract, null);
                foreach ($invoices as $invoice) {
                    $etat = $this->contractManager->etat($invoice->getEcheance());
                    if ($etat === Invoice::ETAT['IMPAYE']) {
                        $invoice->setEtat(Invoice::ETAT['IMPAYE']);
                        $this->em->persist($invoice);
                    }
                    $tabs[$key]['invoices'][] = $invoice->getUuid();
                }
                $data = $tabs;
                $i++;
            // }
        }
        $this->em->flush();
        return $data;
    }

    /**
     * Creation et verification d'avis d'echeance
     * @param object $item
     * @param \DateTime $date
     * @param string $mode
     * @param Contract $contract
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function avisN(object $item, \DateTime $date, string $mode, Contract $contract, Agency $agency)
    {
        /** @var Rent $rent */
        $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'agency' => $agency, 'date' => $date]);
        $avis = null;

        //En cas de generation manuel, on renvoi une exception
        if($mode === 'MANUEL' && $rent && $avis){
            throw new ExceptionApi("Le ".$rent->getMois()." a déjà été généré.",
                ['msg' => "Le ".$rent->getMois()." a déjà été généré."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        //Cas des contrats de type JOURNALIER et MENSUEL
        if ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']) {
            //On vérifie si l'avis a déjà été généré pour la période courante
            $row = [];
            $row['contract'] = $contract->getUuid();
            $row['mois'] = $date->format('Y-m-d');
            $row['charge'] = $contract->getCharge();
            $row['loyer'] = $contract->getLoyer();
            $row['total'] = $contract->getLoyer() + $contract->getCharge();
            $row = json_decode(json_encode($row));
            
            $rent = $this->rentManager->generate($row, $agency, Invoice::MODE[$mode]);
            //Si le loyer n'existe alors on cree l'avis d'écheance
            $paye = 0;
            $impaye = 0;
            foreach ($item->invoices as $row) {
                /** @var Invoice $invoice */
                $invoice = $this->invoiceRepository->findOneByUuid($row);
                $paye += $invoice->getPaye();
                $impaye += $invoice->getImpaye();
            }
            $paye += $rent->getInvoice()->getPaye();
            $impaye += $rent->getInvoice()->getImpaye();
            
            $rentNotice = $this->noticeRepository->findOneByRent($rent);
            if (!$rentNotice) {
                $notice = $this->noticeManager->create($item, $rent, $contract, $paye, $impaye);
                //Envoi d'SMS et MAIL
                $this->tenantMailing->notice($notice);
                $this->tenantSms->notice($notice);
            } 
        }
        //Cas des contrats de type TRIMESTRIELS
        
        //Cas des contrats de type TRIMESTRIELS
    }

    /**
     * Creation et verification d'avis d'echeance trimestriels
     * @param string $periode
     * @param \DateTime $date
     * @param string $mode
     * @param Contract $contract
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function avisT(string $periode, Contract $contract, Agency $agency, $index = null, $y)
    {
        
        $rent = null;
        $item = new \StdClass();
        $item->invoices = [];
        //DATA
        $row = [];
        $row['contract'] = $contract->getUuid();
        $row['mois'] = $periode;
        $row['invoices'] = [];
        $row['index'] = $index;
        $row['year'] = $y;
        $row['charge'] = $contract->getCharge()*3;
        $row['loyer'] = $contract->getLoyer()*3;
        $row['total'] = ($contract->getLoyer() + $contract->getCharge())*3;
        $row = json_decode(json_encode($row));
        $paye = 0;
        $impaye = $row->total - $paye;
        //RENT
        $rent = $this->rentManager->generate($row, $agency, Invoice::MODE['AUTO']);
        // $rent = $this->oldRentManager->generate($row, $agency, Invoice::MODE['AUTO']);
        //INVOICE
        //NOTICE
        $notice = $this->noticeManager->createT($row, $rent, $contract, $paye, $impaye, $periode);
    }

    /**
     * Creation et verification d'avis d'echeance
     * @param object $item
     * @param \DateTime $date
     * @param string $mode
     * @param Contract $contract
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function avis(object $item, \DateTime $date, string $mode, Contract $contract, Agency $agency)
    {
        /** @var Rent $rent */
        $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'agency' => $agency, 'date' => $date]);
        if($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL']) {
            $avis = $this->noticeRepository->findByMonth($contract, $agency, $date);//On verifi s'il y'a un avis d'echeance pour ce mois.
        } else if(
            $contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] ||
            $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL'] ||
            $contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']
        ) {
            /** @var OptionNotice $option */
            $option = $this->optionNoticeRepository->findByMonth($contract, $agency, $date);
            $avis = $option ? $option->getNotice() : null;//On verifi s'il y'a un avis d'echeance pour ce mois.
        }
        //En cas de generation manuel, on renvoi une exception
        if($mode === 'MANUEL' && $rent && $avis){
            throw new ExceptionApi("Le ".$rent->getMois()." a déjà été généré.",
                ['msg' => "Le ".$rent->getMois()." a déjà été généré."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //Cas des contrats de type JOURNALIER et MENSUEL
        if (
            !$rent && 
            !$avis &&
            ($contract->getPeriodicite() === Contract::PERIODICITE['JOURNALIER'] || $contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL'])
        ) {
            $row = [];
            $row['contract'] = $contract->getUuid();
            $row['mois'] = $date->format('Y-m-d');
            $row['charge'] = $contract->getCharge();
            $row['loyer'] = $contract->getLoyer();
            $row['total'] = $contract->getLoyer() + $contract->getCharge();
            $row = json_decode(json_encode($row));
            $rent = $this->rentManager->generate($row, $agency, Invoice::MODE[$mode]);
            //Si le loyer n'existe alors on cree l'avis d'écheance
            $paye = 0;
            $impaye = 0;
            foreach ($item->invoices as $row) {
                /** @var Invoice $invoice */
                $invoice = $this->invoiceRepository->findOneByUuid($row);
                $paye += $invoice->getPaye();
                $impaye += $invoice->getImpaye();
            }
            $paye += $rent->getInvoice()->getPaye();
            $impaye += $rent->getInvoice()->getImpaye();

            $rentNotice = $this->noticeRepository->findOneByRent($rent);
            if (!$rentNotice) {
                $notice = $this->noticeManager->create($item, $rent, $contract, $paye, $impaye);
                //Envoi d'SMS et MAIL
                $this->tenantMailing->notice($notice);
                $this->tenantSms->notice($notice);
            }
        }

        //Cas des contrats de type TRIMESTRIEL, SEMESTRIEL et ANNUEL
        if(
            !$rent && 
            !$option &&
            (
                $contract->getPeriodicite() === Contract::PERIODICITE['TRIMESTRIEL'] ||
                $contract->getPeriodicite() === Contract::PERIODICITE['SEMESTRIEL'] ||
                $contract->getPeriodicite() === Contract::PERIODICITE['ANNUEL']
            )
        ) {
            $row = [];
            $row['contract'] = $contract->getUuid();
            $row['mois'] = $date->format('Y-m-d');
            $row['charge'] = $contract->getCharge();
            $row['loyer'] = $contract->getLoyer();
            $row['total'] = $contract->getLoyer() + $contract->getCharge();
            $row = json_decode(json_encode($row));
            $rent = $this->rentManager->generate($row, $agency, Invoice::MODE[$mode]);
            //Si le loyer n'existe alors on cree l'avis d'écheance
            $paye = 0;
            $impaye = 0;
            foreach ($item->invoices as $row) {
                /** @var Invoice $invoice */
                $invoice = $this->invoiceRepository->findOneByUuid($row);
                $paye += $invoice->getPaye();
                $impaye += $invoice->getImpaye();
            }
            $paye += $rent->getInvoice()->getPaye();
            $impaye += $rent->getInvoice()->getImpaye();

            $notice = $this->noticeManager->create($item, $rent, $contract, $paye, $impaye, $avis);
            //Envoi d'SMS et MAIL
            $this->tenantMailing->notice($notice);
            $this->tenantSms->notice($notice);
        }
    }

    /**
     * @param object $data
     * @return void
     */
    public function generate(object $data)
    {
        /** @var Agency $agency */
        $agency = $this->agencyRepository->findOneByUuid($data->agency);
        if (!$agency) {
            throw new ExceptionApi("L'agence est introuvable.",
                ['msg' => "L'agence est introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!isset($data->type)) {
            throw new ExceptionApi("Veuillez sélectionner correctement le type.",
                ['msg' => "Veuillez sélectionner correctement le type."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (
            isset($data->agency) && TypeVariable::is_not_null($data->agency) && 
            isset($data->type) && TypeVariable::is_not_null($data->type) && 
            $agency && $data->type !== "AVIS"
        ) {
            throw new ExceptionApi("Veuillez sélectionner correctement le type.",
                ['msg' => "Veuillez sélectionner correctement le type."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($data->type === "AVIS") {
            $generate = $this->notice($data, $agency);
        } elseif ($data->type === "RENT") {
            $generate = $this->rent($agency);
        } elseif ($data->type === "PENALITY") {
            $generate = $this->penality($agency);
        } elseif ($data->type === "FACTURE") {
            return;
        } else {
            throw new ExceptionApi("Le type " . $data->type . " sélectionner n'est pas valide.",
                ['msg' => "Le type " . $data->type . " sélectionner n'est pas valide."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        return $generate;
    }
}
