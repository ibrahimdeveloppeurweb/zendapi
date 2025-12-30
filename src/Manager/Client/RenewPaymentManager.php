<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use App\Entity\Client\Wallet;
use App\Entity\Client\Invoice;
use App\Entity\Client\Mandate;
use App\Entity\Client\RenewPayment;
use App\Mailing\TenantMailing;
use App\Entity\Client\Contract;
use App\Entity\Client\Treasury;
use App\Exception\ExceptionApi;
use App\Entity\Client\Repayment;
use App\Entity\Client\Terminate;
use App\Entity\Client\OptionWallet;
use App\Entity\Client\ShortContract;
use App\Manager\Extra\UploaderManager;
use App\Repository\Client\DayRepository;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\RenewPaymentRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionWalletRepository;
use App\Repository\Client\ShortContractRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RenewPaymentManager
{
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $dayRepository;
    private $tenantMailing;
    private $fileRepository;
    private $shortRepository;
    private $uploaderManager;
    private $tenantRepository;
    private $renewPaymentRepository;
    private $invoiceRepository;
    private $treasuryRepository;
    private $contractRepository;
    private $repaymentRepository;
    private $terminateRepository;
    private $optionWalletRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        TenantMailing $tenantMailing,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        RenewPaymentRepository $renewPaymentRepository,
        InvoiceRepository $invoiceRepository,
        TreasuryRepository $treasuryRepository,
        ContractRepository $contractRepository,
        RepaymentRepository $repaymentRepository,
        ShortContractRepository $shortRepository,
        TerminateRepository $terminateRepository,
        OptionWalletRepository $optionWalletRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->dayRepository = $dayRepository;
        $this->fileRepository = $fileRepository;
        $this->shortRepository = $shortRepository;
        $this->uploaderManager = $uploaderManager;
        $this->tenantRepository = $tenantRepository;
        $this->renewPaymentRepository = $renewPaymentRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->contractRepository = $contractRepository;
        $this->terminateRepository = $terminateRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->optionWalletRepository = $optionWalletRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return RenewPayment[]
     */
    public function create(object $data, Agency $agency)
    {
        /** @var RenewPayment[] $payments */
        $renewPayments = [];
        $tabs = array_filter($data->options, function ($option) {
            return $option->checked;
        });
        if (empty($tabs)) {
            throw new ExceptionApi(
                "Veuillez selectionné au moins une facture pour effectué un paiment.",
                ['msg' => "Veuillez selectionné au moins une facture pour effectué un paiment."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        $compte = RenewPayment::COMPTE['CREDIT'];
        /** @var Contract|ShortContract $contract */
        $contract = $data->type !== 'COURT-TERME' ? $this->contractRepository->findOneByUuid($data->contract) : $this->shortRepository->findOneByUuid($data->contract);
        if ($data->type !== 'COURT-TERME' && $contract->getTerminate()) {
            $compte = ($contract->getTerminate()->getSigne() === Terminate::SIGNE['POSITIF']) ? RenewPayment::COMPTE['DEBIT'] : RenewPayment::COMPTE['CREDIT'];
        }

        foreach ($data->options as $item) {
            if ($item->checked === true) {
                /** @var Invoice $invoice */
                $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);
                /** @var Tenant $tenant */
                $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
                $this->checkRequirements($contract, $agency, $data, $item, false);

                $montant = count($tabs) === 1 ? $data->montant : $item->montant;
                $renewPayment = new RenewPayment();
                $renewPayment
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setTreasury($treasury)
                    ->setCompte($compte)
                    ->setFolderUuid($data->folderUuid);
                   
                $this->add($renewPayment, $data, $tenant, $montant, $invoice);
                $this->em->persist($renewPayment);
                $renewPayments[] = $renewPayment;
                    if ($treasury) {
                        $validateurs = $treasury->getValidateurs();
                        $verif = false;
                        foreach ($validateurs as $validateur) {
                            if ($validateur->getUuid() === $this->user->getUuid()) {
                                $verif = true;
                            }
                        }
                       
                        if ($verif) {
                            $invoice = $renewPayment->getInvoice();
                            $paye = $invoice->getPaye() + $renewPayment->getMontant();
                            $invoice->setEtat(($paye === $invoice->getMontant()) ? Invoice::ETAT['SOLDE'] : Invoice::ETAT['EN COURS']);
                            $this->em->persist($invoice);
                            /** @var Day $day */
                            $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);
                            $renewPayment->setEtat(RenewPayment::ETAT['VALIDE']);
                            if(isset($data->isTreso) && $data->isTreso && $data->isTreso === "OUI"){
                                $renewPayment
                                    ->setStatus(RenewPayment::STATUS['CONFIRMER'])
                                    ->setDay($day);
                            }

                            // Le cas ou le paiement concerne une facture d'entrée on solde les loyers avances
                            if ($invoice->getType() === Invoice::TYPE['ENTREE']) {
                                if($invoice->getEtat() === Invoice::ETAT['SOLDE']){
                                    // $this->updateWalletEntree($invoice, $payment, $treasury);
                                }
                                /** @var Invoice[] $invoiceAs */
                                $invoiceAs = $this->invoiceRepository->findAvance($invoice->getContract(), $agency, Invoice::TYPE['LOYER'], Rent::TYPE['AVANCE']);
                                foreach ($invoiceAs as $invoiceA) {
                                    if ($invoiceA->getEtat() !== Invoice::ETAT['SOLDE']) {
                                        $invoiceA->setEtat(Invoice::ETAT['SOLDE']);
                                        $this->em->persist($invoiceA);
                                        // $this->updateWalletLoyer($invoiceA, $payment, $treasury);
                                    }
                                }
                            }else {
                                // $this->updateWalletLoyer($invoice, $payment, $treasury);
                            }
                    }
                }
            }
        }
        $this->em->flush();
        
        return $renewPayment;
    }

    /**
     * Importation de paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function import(object $data, Agency $agency)
    {
        foreach ($data as $item) {
            if ($data->type !== Invoice::TYPE['RESILIATION'] && $data->type !== Invoice::TYPE['ENTREE']) {
                if ($data->montant <= 0) {
                    throw new ExceptionApi(
                        "Le montant ne peut être inférieur ou égal à 0.",
                        ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
            /** @var Invoice $invoice */
            $invoice = $this->invoiceRepository->findOneByUuid($item->invoice);
            if (!$invoice) {
                throw new ExceptionApi(
                    "La facture est introuvable.",
                    ['msg' => "La facture est introuvable."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getEtat() === Invoice::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    "La facture  N°" . $invoice->getCode() . " à été déjà soldé.",
                    ['msg' => "La facture  N°" . $invoice->getCode() . " à été déjà soldé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getContract()->getTerminate() !== null) {
                throw new ExceptionApi(
                    "Ce contrat a une résiliation en cours dont le processus n'a pas encore été abouti.",
                    ['msg' => "Ce contrat a une résiliation en cours dont le processus n'a pas encore été abouti."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            /** @var Payment $payment */
            $check = $this->renewPaymentRepository->findBy(['invoice' => $invoice, 'etat' => RenewPayment::ETAT['INVALIDE'], 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi(
                    "La facture N°" . $invoice->getCode() . " à un paiement en attente de validation.",
                    ['msg' => "La facture N°" . $invoice->getCode() . " à un paiement en attente de validation."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getMontant() < $item->montant) {
                throw new ExceptionApi(
                    "Le montant de la facture N°" . $invoice->getCode() . " ne peut être inférieur au montant saisie.",
                    ['msg' => "Le montant de la facture N°" . $invoice->getCode() . " ne peut être inférieur au montant saisie."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($item->montant > $invoice->getImpaye()) {
                throw new ExceptionApi(
                    "Le montant versé ne peut être supérieur au montant impayé " . number_format($invoice->getImpaye(), 2, ',', ' ') . " de la facture N°" . $invoice->getCode() . ".",
                    ['msg' => "Le montant versé ne peut être supérieur au montant impayé " . number_format($invoice->getImpaye(), 2, ',', ' ') . " de la facture N°" . $invoice->getCode() . "."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            /** @var Invoice $invoice */
            $invoice = $this->invoiceRepository->findOneByUuid($item->invoice);
            $payment = new RenewPayment();
            $payment
                ->setAgency($agency)
                ->setInvoice($invoice);
            $this->add($payment, $item, $invoice->getContract()->getTenant(), $item->montant, $invoice);
            $this->em->persist($payment);
        }
        $this->em->flush();
    }

    /**
     * Confirmer un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Payment[]
     */
    public function confirmate(object $data, Agency $agency)
    {
        /** @var Payment[] $payments */
        $payments = [];
        $tabs = array_filter($data->options, function ($option) {
            return $option->checked;
        });
        if (empty($tabs)) {
            throw new ExceptionApi(
                "Veuillez selectionné au moins un paiement pour effectué la confirmation.",
                ['msg' => "Veuillez selectionné au moins un paiement pour effectué la confirmation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Treasury $treasury */
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        foreach ($data->options as $item) {
            if ($item->checked == true) {
                /** @var RenewPayment $renewPayment */
                $payment = $this->renewPaymentRepository->findOneByUuid($item->uuid);
                $contract = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract() : $payment->getInvoice()->getShort();
                $this->checkRequirements($contract, $agency, $data, $payment, true);
                $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);

                $payment
                    ->setTreasury($treasury)
                    ->setStatus(RenewPayment::STATUS['CONFIRMER'])
                    ->setDay($day);
                $this->em->persist($payment);
                $payments[] = $payment;
            }
        }
        $this->em->flush();
        return $payments;
    }

    /**
     * Valider un paiement
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Payment[]
     */
    public function annuler($uuid, Agency $agency)
    {
        /** @var RenewPayment $payment */
        $payment = $this->renewPaymentRepository->findOneByUuid($uuid);
        $payment->setAnnuler('OUI');
        $invoice = $payment->getInvoice();
        $invoice->setEtat("IMPAYE");
        $this->em->persist($payment);
        $this->em->flush();
        return $payment;
    }

    /**
     * Valider un paiement
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return RenewPayment[]
     */
    public function validate($data, Agency $agency):array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {
            /** @var RenewPayment $renewPayment */
            $payment = $this->renewPaymentRepository->findOneByUuid( $item->uuid);
            if ($payment->getEtat() === RenewPayment::ETAT['VALIDE']) {
                throw new ExceptionApi(
                    "Ce paiement a été déja validé.",
                    ["msg" => "Ce paiement a été déja validé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            
            $invoice = $payment->getInvoice();
            $paye = $invoice->getPaye() + $payment->getMontant();
         
            if ($paye > $invoice->getMontant()) {
                throw new ExceptionApi(
                    "Le montant total des paiements sur cette facture ne peut excéder le montant total de la facture.",
                    ["msg" => "Le montant total des paiements sur cette facture ne peut excéder le montant total de la facture."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $invoice->setEtat(($paye === $invoice->getMontant()) ? Invoice::ETAT['SOLDE'] : Invoice::ETAT['EN COURS']);
            $this->em->persist($invoice);
          
            // Le cas ou le paiement concerne une facture d'entrée on solde les loyers avances
           

            if ($invoice->getType() === Invoice::TYPE['ENTREE']) {
                if($invoice->getEtat() === Invoice::ETAT['SOLDE']){
                    $this->updateWalletEntree($invoice);
                }
                
                /** @var Invoice[] $invoiceAs */
                $invoiceAs = $this->invoiceRepository->findAvance($invoice->getContract(), $agency, Invoice::TYPE['LOYER'], Rent::TYPE['AVANCE']);
                foreach ($invoiceAs as $invoiceA) {
                    if ($invoiceA->getEtat() !== Invoice::ETAT['SOLDE']) {
                        $invoiceA->setEtat(Invoice::ETAT['SOLDE']);
                        $this->em->persist($invoiceA);
                        $this->updateWalletLoyer($invoiceA, $payment);
                    }
                }
            }else{
                $this->updateWalletLoyer($invoice, $payment);
            }
            
            if ($payment->getTreasury()) {
                $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $payment->getTreasury(), 'agency' => $agency]);
                $payment
                    ->setStatus(RenewPayment::STATUS['CONFIRMER'])
                    ->setDay($day);
            }

            $payment->setEtat(RenewPayment::ETAT['VALIDE']);
            $this->em->persist($payment);
            $row[] = $payment;
        }
     
        $this->em->flush();
        //Envoi le mail et SMS
        foreach ($row as $payment) {
            if ($payment->getInvoice()->getType() === Invoice::TYPE['LOYER'] && $payment->getInvoice()->getEtat() === Invoice::ETAT['SOLDE']) {
                $this->tenantMailing->rentRenew($payment->getInvoice()->getRent(), $payment);
                $this->tenantSms->rent($payment->getInvoice()->getRent());
            }
            $this->tenantMailing->renewPayment($payment);
            $this->tenantSms->renewPaiement($payment);
        }
        return $row;
       
    }

    /**
     * Mise a jour du portefeuille
     */
    public function updateWalletEntree($invoice, $payment=null, $treasury=null)
    {
        // je recupere l'agence et le proprietaire concerner par la facture en question
        $agency = $invoice->getAgency();
        $owner = $invoice->getContract()->getRental()->getHouse()->getOwner();
        $house = $invoice->getContract()->getRental()->getHouse();
        $contract = $invoice->getContract();
        $tenant = $invoice->getContract()->getTenant();

        // je recupere le wallet de l'agence et le proprietaire concerner par la facture en question
        $walletA = $agency->getWallet();
        if(!$walletA){
            $walletA = new Wallet();
            $walletA->setType(Wallet::TYPE['OWNER']);
            $agency->setWallet($walletA);
            $this->em->persist($walletA);
        }
        $walletO = $owner->getWallet();
        if(!$walletO){
            $walletO = new Wallet();
            $walletO->setType(Wallet::TYPE['AGENCY']);
            $owner->setWallet($walletO);
            $this->em->persist($walletO);
        }

        // je recupere le solde avant traitement du wallet de l'agence et le proprietaire concerner par la facture en question
        $oldSoldeA = $walletA->getSolde();
        $oldSoldeO = $walletO;

        $dateO = new \DateTime("now");
        if($invoice->getType() === Invoice::TYPE['ENTREE']){
            // traitement de la caution verser 
            $libelleCaution = 'Versement de la caution du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
            $caution = $contract->getCaution();
            if($contract->getCautionReverser() === Contract::CAUTION['AGENCE']) {
                // je traite le cas ou la caution doit etre reverser a l agence
                $this->setOptionWallet(
                    $caution, $agency, null, $invoice, $walletA, $oldSoldeA, $libelleCaution, "CAUTION", "CREDIT", $treasury, $dateO
                );
            } else{
                // je traite le cas ou la caution doit etre reverser au proprietaire
                $this->setOptionWallet(
                    $caution, $agency, null, $invoice, $walletO, $oldSoldeO, $libelleCaution, "CAUTION", "CREDIT", $treasury, $dateO
                );
            }

            foreach ($invoice->getOptions() as $key => $item) {
                $montant = $item->getTotal();
                if ($item->getTotal() > 0) {
                    if ($item->getLibelle() === "Caution CIE / SODECI (25%)") {
                        // traitement des cautions CIE/SODECI
                        $libelle = 'Versement de la caution CIE/SODECI du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Honoraire d'agence") {
                        // traitement des Honoraires d'agence
                        $libelle = "Versement Honoraires d'agence du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Timbres fiscaux (légalisation bail)") {
                        // traitement des Honoraires d'agence
                        $libelle = "Versement Timbres fiscaux (légalisation bail) du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Droit simple d'enregistrement (DS)" || $item->getLibelle() === "Droit d'enregistrement (2.5%)"|| $item->getLibelle() === "Droit d'enregistrement") {
                        // traitement des Droit d'enregistrement
                        $libelle = "Versement Droit d'enregistrement du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Frais de dossier (non remboursable)") {
                        // traitement des Droit d'enregistrement
                        $libelle = "Versement frais de dossier d'enregistrement du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Frais d\'assurance (la compagnie au choix du client)") {
                        // traitement des Droit d'enregistrement
                        $libelle = "Versement Frais d'assurance du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }else {
                        // traitement des autres options de facture
                        $libelle = "Versement ".$item->getLibelle()." du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    } 
                }
            }
        }
    }

    /**
     * Mise a jour du portefeuille
     */
    public function updateWalletLoyer($invoice, $payment=null, $treasury=null)
    {
       
        // je recupere l'agence et le proprietaire concerner par la facture en question
        $agency = $invoice->getAgency();
        $owner = $invoice->getContract()->getRental()->getHouse()->getOwner();
        $contract = $invoice->getContract();
        $mandat = $invoice->getContract()->getRental()->getHouse()->getMandate();
        $house = $invoice->getContract()->getRental()->getHouse();
        
        //  je recupere le wallet de l'agence et le proprietaire concerner par la facture en question
        $walletA = $agency->getWallet();

        if(!$walletA){
            $walletA = new Wallet();
            $agency->setType(Wallet::TYPE['OWNER']);
            $owner->setWallet($walletA);
            $this->em->persist($walletA);
        }
        $walletO = $owner->getWallet();
        if(!$walletO){
            $walletO = new Wallet();
            $walletO->setType(Wallet::TYPE['AGENCY']);
            $owner->setWallet($walletO);
            $this->em->persist($walletO);
        }

        // je recupere le solde avant traitement du wallet de l'agence et le proprietaire concerner par la facture en question
        $oldSoldeA = $walletA->getSolde();
        $oldSoldeO = $walletO->getSolde();

        // $montant = $invoice->getRent()->getType() !== Rent::TYPE['AVANCE'] ? $payment->getMontant() : $invoice->getMontant();
        $montant =  $invoice->getMontant();
        $dateO = $payment->getCreatedAt();
        if($invoice->getType() === Invoice::TYPE['LOYER']){
            // je verifie si le　mandat est valide
            if($mandat->getEtat() === Mandate::ETAT['VALIDE']){
                $mois = $invoice->getRent()->getMois();

                // je traite le cas ou la commission de le loyer est en pourcentage
                if ($mandat->getFacturation() === Mandate::FACTURATION['PRC'] ) {
                    // commission que l agence encaisse
                    $commission = ($montant * $mandat->getCommission()) / 100;
                    // mise a jour du wallet de l'agence EN CREDIT
                    $libelleA = 'Commission ('.$mandat->getCommission().' %) AGENCE, '.$mois. ','.$contract->getTenant()->getNom(). ': '.$contract->getRental()->getLibelle();
                    $this->setOptionWallet(
                        $commission, $agency, $payment, $invoice, $walletA, $oldSoldeA, $libelleA, "COMMISSION", "CREDIT", $treasury, $dateO, $house
                    );

                    // mise a jour du wallet du proprietaire
                    $libelleO = $mois. ', '.$contract->getTenant()->getNom(). ':'.$contract->getRental()->getLibelle();
                    $this->setOptionWallet(
                        $montant, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelleO, "LOYER", "CREDIT", $treasury, $dateO, $house
                    );

                    // mise a jour du wallet dU PROPRIETAIRE  EN DEBIT
                    $libelle = 'Commission ('.$mandat->getCommission().' %) AGENCE, '.$mois. ','.$contract->getTenant()->getNom(). ':'.$contract->getRental()->getLibelle();
                    $this->setOptionWallet(
                        $commission, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelle, "COMMISSION", "DEBIT", $treasury, $dateO, $house
                    );

                    if($mandat->getTva() !== Mandate::TVA['NON']){
                        $prcTva = $agency->getSetting()->getTva();
                        $tva = $prcTva > 0 ? ($commission * $prcTva) / 100 : 0;
                        if($prcTva > 0 && $tva > 0){
                            $libelleTva = "Prelevement de la tva sur commission (". $prcTva." %) pour le ".$mois. ' du contrat N° '.$contract->getCode(). ' de la locative '.$contract->getRental()->getLibelle();
                            if($mandat->getTva() === "AGENCE"){
                                // mise a jour du wallet de l agence par rapport a la tva sur commission
                                $this->setOptionWallet(
                                    $tva, $agency, $payment, $invoice, $walletA, $oldSoldeA, $libelleTva, "TVA_COMMISSION", "DEBIT", $treasury, $dateO, $house
                                );
                            }else {
                                // mise a jour du wallet de du proprietaire par rapport a la tva sur commission
                                $this->setOptionWallet(
                                    $tva, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelleTva, "TVA_COMMISSION", "DEBIT", $treasury, $dateO, $house
                                );
                            }
                        }
                    }
                }else {
                    // mise a jour du wallet du proprietaire
                    $libelleO = $mois. ', '.$contract->getTenant()->getNom(). ':'.$contract->getRental()->getLibelle();
                    $this->setOptionWallet(
                        $montant, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelleO, "LOYER", "CREDIT", $treasury, $dateO, $house
                    );
                }
            }
        }
       
    }

    /**
     * Mise a jour du portefeuille
     */
    public function setOptionWallet($montant, $agency, $payment, $invoice, $wallet, $old, $libelle, $type, $debitOrCredit="CREDIT", $treasury, $dateO, $house=null)
    {
        if($debitOrCredit === "CREDIT"){
            $solde = $montant + $wallet->getSolde();
        }else{
            $solde = $wallet->getSolde() > $montant ?  $wallet->getSolde() - $montant : $montant - $wallet->getSolde();
        }
        $oldOpt = null;
        $parentOld = 0;
        $parentNew = 0;
        if ($house) {
            $oldOpt = $this->optionWalletRepository->findLatestByHouse($agency, $house);
            $parentOld = $oldOpt ? $oldOpt->getSoldeOldParent() : 0;
            if($debitOrCredit === "CREDIT"){
                $parentNew = $parentOld + $montant;
            }else{
                $parentNew = $parentOld - $montant;
            }
        }
        
        $optWallet = new OptionWallet();
        $optWallet
            ->setDateO($dateO)
            ->setAgency($agency)
            ->setHouse($house)
            ->setWallet($wallet)
            ->setSoldeNew($solde)
            ->setInvoice($invoice)
            ->setLibelle($libelle)
            ->setTreasury($treasury)
            ->setSoldeNewParent($parentNew)
            ->setSoldeOldParent($parentOld)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde());
        $this->em->persist($optWallet);


        if($debitOrCredit === "CREDIT"){
            $optWallet->setCredit($montant);
        }else{
            $optWallet->setDebit($montant);
        }

        $wallet->setSolde($solde);
        $this->em->persist($wallet);

        if ($type === "CAUTION") {
            $optWallet->setType(OptionWallet::TYPE['CAUTION']);
            $wallet->setCaution($wallet->getCaution() + $montant);
            $optWallet->setCaution($wallet->getCaution() + $montant);
        }elseif ($type === "LOYER") {
            $optWallet->setType(OptionWallet::TYPE['LOYER']);
            $wallet->setLoyer($wallet->getLoyer() + $montant);
            $optWallet->setLoyer($wallet->getLoyer() + $montant);
        }elseif ($type === "COMMISSION") {
            $optWallet->setType(OptionWallet::TYPE['COMMISION_LOYER']);
            $wallet->setCommission($wallet->getCommission() + $montant);
            $optWallet->setCommission($wallet->getCommission() + $montant);
        }elseif ($type === "TVA_COMMISSION") {
            $optWallet->setType(OptionWallet::TYPE['TVA_COMMISSION']);
            $wallet->setImpotCommission($wallet->getImpotCommission() + $montant);
            $optWallet->setImpotCommission($wallet->getImpotCommission() + $montant);
        }elseif ($type === "Caution CIE / SODECI (25%)") {
            $optWallet->setType(OptionWallet::TYPE['CIE_SODECI']);
            $wallet->setCieSodeci($wallet->getCieSodeci() + $montant);
            $optWallet->setCieSodeci($wallet->getCieSodeci() + $montant);
        }elseif ($type === "Honoraire d'agence") {
            $optWallet->setType(OptionWallet::TYPE['HONORAIRE']);
            $wallet->setHonoraire($wallet->getHonoraire() + $montant);
            $optWallet->setHonoraire($wallet->getHonoraire() + $montant);
        }elseif ($type === "Timbres fiscaux (légalisation bail)") {
            $optWallet->setType(OptionWallet::TYPE['TIMBRE']);
            $wallet->setTimbre($wallet->getTimbre() + $montant);
            $optWallet->setTimbre($wallet->getTimbre() + $montant);
        }elseif ($type === "Droit simple d'enregistrement (DS)" || $type === "Droit d'enregistrement (2.5%)"|| $type === "Droit d'enregistrement") {
            $optWallet->setType(OptionWallet::TYPE['DROITS_ENREGISTREMENT']);
            $wallet->setDroitEnregistrement($wallet->getDroitEnregistrement() + $montant);
            $optWallet->setDroitEnregistrement($wallet->getDroitEnregistrement() + $montant);
        }elseif ($type === "Frais de dossier (non remboursable)") {
            $optWallet->setType(OptionWallet::TYPE['FRAIS_DOSSIER']);
            $wallet->setFraisDossierLocation($wallet->getFraisDossierLocation() + $montant);
            $optWallet->setFraisDossierLocation($wallet->getFraisDossierLocation() + $montant);
        }elseif ($type === "Frais d\'assurance (la compagnie au choix du client)") {
            $optWallet->setType(OptionWallet::TYPE['FRAIS_ASSURANCE']);
            $wallet->setFraisAssurance($wallet->getFraisAssurance() + $montant);
            $optWallet->setFraisAssurance($wallet->getFraisAssurance() + $montant);
        }else {
            $optWallet->setType(OptionWallet::TYPE['AUTRE']);
            $wallet->setAutre($wallet->getAutre() + $montant);
            $optWallet->setAutre($wallet->getAutre() + $montant);
        } 
        $this->em->persist($wallet);
        $this->em->persist($optWallet);
        if($payment && $invoice->getRent()->getType() !== Rent::TYPE['AVANCE']){  $optWallet->setPayment($payment); }

        $this->em->persist($optWallet);
    }

    /**
     * Modification d'un paiement
     * @param object $data
     * @param string $uuid
     * @throws ExceptionApi
     * @return RenewPayment
     */
    public function update(object $data, string $uuid)
    {
        if ($data->type !== Invoice::TYPE['RESILIATION'] && $data->type !== Invoice::TYPE['ENTREE']) {
            if ($data->montant <= 0) {
                throw new ExceptionApi(
                    "Le montant ne peut être inférieur ou égal à 0.",
                    ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        /** @var RenewPayment $renewPayment */
        $renewPayment = $this->renewPaymentRepository->findOneByUuid($uuid);
        $folderUuid = $renewPayment->getFolder() ? $renewPayment->getFolder()->getUuid() : null;
        if ($renewPayment->getEtat() === RenewPayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->options as $item) {
            $tenant = $renewPayment->getInvoice()->getContract() ? $renewPayment->getInvoice()->getContract()->getTenant() : $renewPayment->getInvoice()->getShort()->getTenant();
            $this->add($renewPayment, $data, $tenant, $data->montant, $renewPayment->getInvoice());
        }

        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du paiement
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du paiement
                $this->deleteFolder($renewPayment, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au paiement
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $renewPayment->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($renewPayment);
        $this->em->flush();
        return $renewPayment;
    }

    /**
     * Supprimer un fichier
     * @param Payment $payment
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(RenewPayment $payment, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $payment->setFolder(null);
        } else {
            $payment->setFolderUuid($folderUuid);
        }
    }

    /**
     * Supprimer un paiement
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var RenewPayment $renewPayment */
        $payment = $this->renewPaymentRepository->findOneByUuid($uuid);
        if ($renewPayment->getEtat() === RenewPayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déjà validé.",
                ["msg" => "Cet paiement a été déjà validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($renewPayment->getStatus() === RenewPayment::STATUS['CONFIRMER']) {
            throw new ExceptionApi(
                "Cet paiement a déjà été confirmé.",
                ["msg" => "Cet paiement a déjà été confirmé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($payment->getStatus() === RenewPayment::REVERSE['OUI']) {
            throw new ExceptionApi(
                "Cet paiement a déjà été reversé.",
                ["msg" => "Cet paiement a déjà été reversé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($payment);
        $this->em->flush();
    }

    /**
     * Add function
     * @param Payment $payment
     * @param object $data
     * @param Tenant $tenant
     * @param float $montant
     * @param Invoice $invoice
     * @throws ExceptionApi
     * @return void
     */
    public function add(RenewPayment $payment, object $data, Tenant $tenant, float $montant, Invoice $invoice)
    {
        $payment
            ->setMontant($montant)
            ->setMode($data->mode)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(RenewPayment::EFFECTUE[$data->effectue])
            ->setEtat(RenewPayment::ETAT['INVALIDE'])
            ->setTiers(isset($data->tiers) && $data->tiers ? $data->tiers : $tenant->getNom())
            ->setSource(isset($data->source) && $data->source ? $data->source : null)
            ->setNumero(isset($data->numero) && $data->numero ? $data->numero : null);
        $type = isset($data->type) ? $data->type : $invoice->getType();
        if ($type === 'LOYER') {
            $mtn = $montant - $invoice->getContract()->getCharge();
            $payment
                ->setLoyer($invoice->getPaye() === 0 ? $mtn : $montant)
                ->setCharge($invoice->getPaye() === 0 ? $invoice->getContract()->getCharge() : 0);
        }
        $paye = $invoice->getPaye() + $payment->getMontant();
        if ($paye > $invoice->getMontant()) {
            throw new ExceptionApi(
                "Le montant total des paiements sur la facture " . $invoice->getLibelle() . " ne peut excéder le montant total de ladite facture.",
                ["msg" => "Le montant total des paiements sur la facture " . $invoice->getLibelle() . " ne peut excéder le montant total de ladite facture."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->treasury)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
            $payment->setTreasury($treasury);
        }
    }

    /**
     * Validation
     * @param Contract|ShortContract $contract
     * @param Agency $agency
     * @param object $data
     * @param mixed $item
     * @param boolean $verif
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements($contract, Agency $agency, object $data, $item, bool $verif)
    {
        if($contract instanceof Contract) {
            $terminate = $this->terminateRepository->findOneByContract($contract);
            if ($terminate && $terminate->getEtat() === Terminate::ETAT['INVALIDE']) {
                throw new ExceptionApi(
                    "Ce contrat fait l'objet d'une résiliation, il ne peut donc faire l'objet d'un paiement présentement.",
                    ['msg' => "Ce contrat fait l'objet d'une résiliation, il ne peut donc faire l'objet d'un paiement présentement."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if ($verif) {
            if ($item->getStatus() === RenewPayment::STATUS['CONFIRMER']) {
                throw new ExceptionApi(
                    "Ce paiement a déjà été confirmé.",
                    ['msg' => "Ce paiement a déjà été confirmé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($item->getStatus() === RenewPayment::STATUS['CONFIRMER']) {
                throw new ExceptionApi(
                    "Ce paiement a déjà été confirmé.",
                    ['msg' => "Ce paiement a déjà été confirmé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if (empty($data->options)) {
                throw new ExceptionApi(
                    "Veuillez selectionné au moins une paiment pour effectué une confirmation.",
                    ['msg' => "Veuillez selectionné au moins une paiment pour effectué une confirmation."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if (!$verif) {
            $owner = $contract->getRental()->getHouse()->getOwner();
            $check = $this->repaymentRepository->findBy(["owner" => $owner, "etat" => Repayment::ETAT['INVALIDE']]);
            if ($check) {
                throw new ExceptionApi(
                    "Vous ne pouvez effectuer de paiement sur ce contrat, car il y'a un reversement en attente de validation sur ce bien.",
                    ['msg' => "Vous ne pouvez effectuer de paiement sur ce contrat, car il y'a un reversement en attente de validation sur ce bien."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if (empty($data->options)) {
                throw new ExceptionApi(
                    "Veuillez selectionné au moins une facture pour effectué un paiment.",
                    ['msg' => "Veuillez selectionné au moins une facture pour effectué un paiment."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);
            $check = $this->renewPaymentRepository->findOneBy(['invoice' => $invoice, 'annuler' => RenewPayment::ANNULER['NON'], 'etat' => RenewPayment::ETAT['INVALIDE'], 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi(
                    "La facture " . $invoice->getLibelle() . " à un paiement en attente de validation.",
                    ['msg' => "La facture " . $invoice->getLibelle() . " à un paiement en attente de validation."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getMontant() < $item->montant) {
                throw new ExceptionApi(
                    "Le montant de la facture est inférieur au montant saisie.",
                    ['msg' => "Le montant de la facture est inférieur au montant saisie."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getEtat() === Invoice::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    "La facture " . $invoice->getLibelle() . " à été déjà soldé.",
                    ['msg' => "La facture " . $invoice->getLibelle() . " à été déjà soldé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
            if ($tenant->getAgency() !== $this->user->getAgency()) {
                throw new ExceptionApi(
                    "Vous n'avez pas accès à cette ressource.",
                    ['msg' => "Vous n'avez pas accès à cette ressource."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if($contract instanceof Contract) {
                if ($data->type !== 'RESILIATION' && $terminate && $terminate->getEtat() === Terminate::ETAT['INVALIDE']) {
                    throw new ExceptionApi(
                        "Résiliation en cours dont le processus n'a pas encore été aboutir.",
                        ['msg' => "Résiliation en cours dont le processus n'a pas encore été aboutir."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
            if ($data->type == 'LOYER') {
                if ($invoice->getPaye() == 0) {
                    if ($data->montant < $invoice->getContract()->getCharge()) {
                        throw new ExceptionApi(
                            "Le montant total des payments ne peut etre inférieur au montant charge.",
                            ['msg' => "Le montant total des payments ne peut etre inférieur au montant charge."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
            }
        }
    }

    /**
     * Validation WEB
     * @param Agency $agency
     * @param object $data
     * @param Invoice $invoice
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirementsWeb(Agency $agency, object $data, Invoice $invoice)
    {
        if ($data->type !== Invoice::TYPE['RESILIATION'] && $data->type !== Invoice::TYPE['ENTREE']) {
            if ($data->montant <= 0) {
                throw new ExceptionApi(
                    "Le montant ne peut être inférieur ou égal à 0.",
                    ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        $check = $this->renewPaymentRepository->findOneBy(['invoice' => $invoice, 'etat' => RenewPayment::ETAT['INVALIDE'], 'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi(
                "La facture " . strtoupper($invoice->getLibelle()) . " à un paiement en attente de validation.",
                ['msg' => "La facture " . $invoice->getLibelle() . " à un paiement en attente de validation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($invoice->getMontant() < $data->montant) {
            throw new ExceptionApi(
                "Le montant de la facture est inférieur au montant saisie.",
                ['msg' => "Le montant de la facture est inférieur au montant saisie."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($invoice->getEtat() === Invoice::ETAT['SOLDE']) {
            throw new ExceptionApi(
                "La facture " . $invoice->getLibelle() . " à été déjà soldé.",
                ['msg' => "La facture " . $invoice->getLibelle() . " à été déjà soldé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if($invoice->getContract() instanceof Contract) {
            if ($invoice->getContract()->getTerminate() !== null) {
                throw new ExceptionApi(
                    "Ce contrat a une résiliation en cours dont le processus n'a pas encore été abouti.",
                    ['msg' => "Ce contrat a une résiliation en cours dont le processus n'a pas encore été abouti."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if ($invoice->getPaye() === 0) {
            if ($data->montant < $invoice->getContract()->getCharge()) {
                throw new ExceptionApi(
                    "Le montant total des paiements ne peut etre inférieur au montant charge.",
                    ['msg' => "Le montant total des paiements ne peut etre inférieur au montant charge."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
