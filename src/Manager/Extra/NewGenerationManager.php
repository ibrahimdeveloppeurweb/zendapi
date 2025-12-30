<?php

namespace App\Manager\Extra;

use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Entity\Client\GroupedContract;
use App\Entity\Client\Invoice;
use App\Entity\Client\Rent;
use App\Exception\ExceptionApi;
use App\Mailing\TenantMailing;
use App\Manager\Client\GroupedContractManager;
use App\Manager\Client\NoticeManager;
use App\Manager\Client\OldRentManager;
use App\Repository\Client\GroupedContractRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\RentRepository;
use App\Sms\TenantSms;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Manager\Client\ContractManager;
use App\Repository\Client\ContractRepository;

class NewGenerationManager
{
    private $em;
    public $tenantSms;
    private $tenantMailing;
    private $noticeManager;
    private $rentRepository;
    private $noticeRepository;
    private $invoiceRepository;
    private $contractRepository;
    private $contractManager;
    private $oldRentManager;
    private $groupedContractRepository;
    private $groupedContractManager;
    public function __construct(
        EntityManagerInterface $em,
        TenantSms $tenantSms,
        TenantMailing $tenantMailing,
        NoticeManager $noticeManager,
        RentRepository $rentRepository,
        NoticeRepository $noticeRepository,
        InvoiceRepository $invoiceRepository,
        ContractManager $contractManager,
        ContractRepository $contractRepository,
        OldRentManager $oldRentManager,
        GroupedContractRepository $groupedContractRepository,
        GroupedContractManager $groupedContractManager
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->noticeManager = $noticeManager;
        $this->rentRepository = $rentRepository;
        $this->noticeRepository = $noticeRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->oldRentManager = $oldRentManager;
        $this->contractRepository = $contractRepository;
        $this->contractManager = $contractManager;
        $this->groupedContractRepository = $groupedContractRepository;
        $this->groupedContractManager = $groupedContractManager;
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

        $avis = $this->noticeRepository->findByMonth($contract, $agency, $date);//On verifi s'il y'a un avis d'echeance pour ce mois.

        //En cas de generation manuel, on renvoi une exception
        if($mode === 'MANUEL' && $rent && $avis){
            throw new ExceptionApi("Le ".$rent->getMois()." a déjà été généré.",
                ['msg' => "Le ".$rent->getMois()." a déjà été généré."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //Cas des contrats de type MENSUEL
        if (
            !$rent &&
            !$avis &&
            ($contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL'])
        ) {
            $row = [];
            $row['contract'] = $contract->getUuid();
            $row['mois'] = $date->format('Y-m-d');
            $row['charge'] = $contract->getCharge();
            $row['loyer'] = $contract->getLoyer();
            $row['total'] = $contract->getLoyer() + $contract->getCharge();
            $row = json_decode(json_encode($row));
            $rent = $this->oldRentManager->generate($row, $agency, Invoice::MODE[$mode]);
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
                try {
                    $this->tenantMailing->notice($notice);
                } catch (\Exception $e) {

                }
                $this->tenantSms->notice($notice);
            }
        }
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
    public function avisG(object $item, \DateTime $date, string $mode, GroupedContract $contract, Agency $agency)
    {
        /** @var Rent $rent */
        $rent = $this->rentRepository->findOneBy(['groupedContract' => $contract, 'agency' => $agency, 'date' => $date]);

        $avis = $this->noticeRepository->findByMonthG($contract, $agency, $date);//On verifi s'il y'a un avis d'echeance pour ce mois.

        //En cas de generation manuel, on renvoi une exception
        if($mode === 'MANUEL' && $rent && $avis){
            throw new ExceptionApi("Le ".$rent->getMois()." a déjà été généré.",
                ['msg' => "Le ".$rent->getMois()." a déjà été généré."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        //Cas des contrats de type MENSUEL
        if (
            !$rent &&
            !$avis &&
            ($contract->getPeriodicite() === Contract::PERIODICITE['MENSUEL'])
        ) {
            $row = [];
            $row['contract'] = $contract->getUuid();
            $row['mois'] = $date->format('Y-m-d');
            $row['charge'] = $contract->getCharge();
            $row['loyer'] = $contract->getLoyer();
            $row['total'] = $contract->getLoyer() + $contract->getCharge();
            $row = json_decode(json_encode($row));
            $rent = $this->oldRentManager->generateG($row, $agency, Invoice::MODE[$mode]);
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
                $notice = $this->noticeManager->createG($item, $rent, $contract, $paye, $impaye);
                //Envoi d'SMS et MAIL
                /*try {
                    $this->tenantMailing->notice($notice);
                } catch (\Exception $e) {

                }
                $this->tenantSms->notice($notice);*/
            }
        }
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
     * @param Agency|null $agency
     * @return array
     */
    public function checkInvoiceImpayeForGroupedContract(?Agency $agency): array
    {
        $data = [];
        //verifions si la date d'écheance des factures en attente de paiement est valide
        /** @var GroupedContract[] $contracts */
        $contracts = $this->groupedContractRepository->findByAgencyActif($agency);
        $i = 0;
        foreach ($contracts as $key => $contract) {
            // if ($i <= 250) {
            $tabs[$key]['contract'] = $contract->getUuid();
            $tabs[$key]['invoices'] = [];
            // listes des factures non solde en fonction d'un contrat
            $invoices = $this->invoiceRepository->findByGroupedContratTypeRent($contract, null);
            foreach ($invoices as $invoice) {
                $etat = $this->groupedContractManager->etat($invoice->getEcheance());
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
}