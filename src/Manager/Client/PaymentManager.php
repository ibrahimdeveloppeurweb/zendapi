<?php

namespace App\Manager\Client;

use App\Repository\Client\GroupedContractRepository;
use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use App\Entity\Client\Wallet;
use App\Entity\Client\Invoice;
use App\Entity\Client\Mandate;
use App\Entity\Client\Payment;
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
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionWalletRepository;
use App\Repository\Client\ShortContractRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PaymentManager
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
    private $paymentRepository;
    private $invoiceRepository;
    private $treasuryRepository;
    private $contractRepository;
    private $repaymentRepository;
    private $terminateRepository;
    private $optionWalletRepository;
    private $groupedContractRepository;
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        TenantMailing $tenantMailing,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        PaymentRepository $paymentRepository,
        InvoiceRepository $invoiceRepository,
        TreasuryRepository $treasuryRepository,
        ContractRepository $contractRepository,
        RepaymentRepository $repaymentRepository,
        ShortContractRepository $shortRepository,
        TerminateRepository $terminateRepository,
        OptionWalletRepository $optionWalletRepository,
        GroupedContractRepository $groupedContractRepository
    ) {
        $this->em = $em;
        $this->tenantSms = $tenantSms;
        $this->tenantMailing = $tenantMailing;
        $this->dayRepository = $dayRepository;
        $this->fileRepository = $fileRepository;
        $this->shortRepository = $shortRepository;
        $this->uploaderManager = $uploaderManager;
        $this->tenantRepository = $tenantRepository;
        $this->paymentRepository = $paymentRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->contractRepository = $contractRepository;
        $this->terminateRepository = $terminateRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->optionWalletRepository = $optionWalletRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->groupedContractRepository = $groupedContractRepository;
    }

    /**
     * Ajouter un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Payment[]
     */
    public function create(object $data, Agency $agency)
    {
        /** @var Payment[] $payments */
        $payments = [];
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
        $compte = Payment::COMPTE['CREDIT'];
        /** @var Contract|ShortContract $contract */
        $contract = $data->type !== 'COURT-TERME' ? $this->contractRepository->findOneByUuid($data->contract) : $this->shortRepository->findOneByUuid($data->contract);

        $groupedContract = $this->groupedContractRepository->findOneByUuid($data->contract);
        if ($contract) {
            if ($data->type !== 'COURT-TERME' && $contract->getTerminate()) {
                $compte = ($contract->getTerminate()->getSigne() === Terminate::SIGNE['POSITIF']) ? Payment::COMPTE['DEBIT'] : Payment::COMPTE['CREDIT'];
            }
        }
        /*if ($groupedContract) {
            if ($groupedContract->getTerminate()) {
                $compte = ($groupedContract->getTerminate()->getSigne() === Terminate::SIGNE['POSITIF']) ? Payment::COMPTE['DEBIT'] : Payment::COMPTE['CREDIT'];
            }
        }*/
        $compte = Payment::COMPTE['CREDIT'];
        foreach ($data->options as $item) {
            if ($item->checked === true) {
                /** @var Invoice $invoice */
                $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);
                /** @var Tenant $tenant */
                $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
                $this->checkRequirements($contract ?: $groupedContract, $agency, $data, $item, false);

                $montant = count($tabs) === 1 ? $data->montant : $item->montant;
                $payment = new Payment();
                $payment
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setTreasury($treasury)
                    ->setCompte($compte)
                    ->setFolderUuid($data->folderUuid);
                $this->add($payment, $data, $tenant, $montant, $invoice);
                $this->em->persist($payment);
                $payments[] = $payment;
                if ($treasury) {
                    $validateurs = $treasury->getValidateurs();
                    $verif = false;
                    foreach ($validateurs as $validateur) {
                        if ($validateur->getUuid() === $this->user->getUuid()) {
                            $verif = true;
                        }
                    }

                    if ($verif) {
                        $invoice = $payment->getInvoice();
                        $paye = $invoice->getPaye() + $payment->getMontant();
                        $invoice->setEtat(($paye === $invoice->getMontant()) ? Invoice::ETAT['SOLDE'] : Invoice::ETAT['EN COURS']);
                        $this->em->persist($invoice);
                        /** @var Day $day */
                        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);
                        $payment->setEtat(Payment::ETAT['VALIDE']);
                        if(isset($data->isTreso) && $data->isTreso && $data->isTreso === "OUI"){
                            $payment
                                ->setStatus(Payment::STATUS['CONFIRMER'])
                                ->setDay($day);
                        }

                        // Le cas ou le paiement concerne une facture d'entrée on solde les loyers avances
                        if ($invoice->getType() === Invoice::TYPE['ENTREE']) {
                            if($invoice->getEtat() === Invoice::ETAT['SOLDE']){
                                $this->updateWalletEntree($invoice, $payment, $treasury);
                            }
                            $invoiceAs = [];
                            $contract = $invoice->getContract();
                            $groupedContract = $invoice->getGroupedContract();
                            if ($contract) {
                                /** @var Invoice[] $invoiceAs */
                                $invoiceAs = $this->invoiceRepository->findAvance($contract, $agency, Invoice::TYPE['LOYER'], Rent::TYPE['AVANCE']);
                            }
                            if ($groupedContract) {
                                /** @var Invoice[] $invoiceAs */
                                $invoiceAs = $this->invoiceRepository->findAvanceGrouped($groupedContract, $agency, Invoice::TYPE['LOYER'], Rent::TYPE['AVANCE']);
                            }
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


                        //Envoi le mail et SMS
                        if ($payment->getInvoice()->getType() === Invoice::TYPE['LOYER'] && $payment->getInvoice()->getEtat() === Invoice::ETAT['SOLDE']) {
                            $this->tenantMailing->rent($payment->getInvoice()->getRent(), $payment);
                            $this->tenantSms->rent($payment->getInvoice()->getRent());
                        }
                        $this->tenantMailing->payment($payment);
                        $this->tenantSms->paiement($payment);
                    }
                }
            }
        }
        $this->em->flush();
        return $payments;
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
            $check = $this->paymentRepository->findBy(['invoice' => $invoice, 'etat' => Payment::ETAT['INVALIDE'], 'agency' => $agency]);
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
            $payment = new Payment();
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
                /** @var Payment $payment */
                $payment = $this->paymentRepository->findOneByUuid($item->uuid);
                $contract = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract() : $payment->getInvoice()->getShort();
                $groupedContract = $payment->getInvoice()->getGroupedContract();
                $this->checkRequirements($contract ?: $groupedContract, $agency, $data, $payment, true);
                $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);

                $payment
                    ->setTreasury($treasury)
                    ->setStatus(Payment::STATUS['CONFIRMER'])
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
        /** @var Payment $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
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
     * @return Payment[]
     */
    public function validate($data, Agency $agency):array
    {
        $row = [];

        foreach ($data->checkedAll as  $item) {
            /** @var Payment $payment */
            $payment = $this->paymentRepository->findOneByUuid( $item->uuid);
            if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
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
                $invoiceAs = [];

                if ($invoice->getContract()) {
                    $invoiceAs = $this->invoiceRepository->findAvance($invoice->getContract(), $agency, Invoice::TYPE['LOYER'], Rent::TYPE['AVANCE']);
                }
                if ($invoice->getGroupedContract()) {
                    $invoiceAs = $this->invoiceRepository->findAvanceGrouped($invoice->getGroupedContract(), $agency, Invoice::TYPE['LOYER'], Rent::TYPE['AVANCE']);
                }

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
                    ->setStatus(Payment::STATUS['CONFIRMER'])
                    ->setDay($day);
            }
            $payment->setEtat(Payment::ETAT['VALIDE']);
            $this->em->persist($payment);
            $row[] = $payment;
        }

        $this->em->flush();
        //Envoi le mail et SMS
        foreach ($row as $payment) {
            if ($payment->getInvoice()->getType() === Invoice::TYPE['LOYER'] && $payment->getInvoice()->getEtat() === Invoice::ETAT['SOLDE']) {
                $this->tenantMailing->rent($payment->getInvoice()->getRent(), $payment);
                $this->tenantSms->rent($payment->getInvoice()->getRent());
            }
            $this->tenantMailing->payment($payment);
            $this->tenantSms->paiement($payment);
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

        $contract = $invoice->getContract();
        $groupedContract = $invoice->getGroupedContract();
        $owner = null;
        $house = null;
        $tenant = null;
        if ($contract) {
            $owner = $contract->getRental()->getHouse()->getOwner();
            $house = $contract->getRental()->getHouse();
            $tenant = $contract->getTenant();
        }

        if ($groupedContract) {
            $owner = $groupedContract->getOwner();
            $house = $groupedContract->getHouse();
            $tenant = $groupedContract->getTenant();
        }

        $contract = $contract ?: $groupedContract;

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
            if ($contract instanceof Contract) {
                $libelleCaution = 'Versement de la caution du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
            } else {
                $locatives = null;
                foreach ($groupedContract->getRentals() as $locative) {
                    $locatives .= ' - ' . $locative->getLibelle();
                }
                $libelleCaution = 'Versement de la caution du contrat N° '.$groupedContract->getCode(). 'des locatives '.$locatives;
            }
            $caution = $contract->getCaution();
            if($contract instanceof Contract && $contract->getCautionReverser() === Contract::CAUTION['AGENCE']) {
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

            // traitement des mois d'avance verser (comme la caution, ils doivent etre ajoutés au wallet)
            // Mais il faut d'abord calculer en tenant compte des charges selon le mandat
            $moisAvance = null;
            $montantAvanceTotal = null;
            $chargeContrat = null;
            $mandat = $house ? $house->getMandate() : null;
            
            if ($invoice->getContract() && method_exists($invoice->getContract(), 'getMoisAvance') && method_exists($invoice->getContract(), 'getAvance') && method_exists($invoice->getContract(), 'getCharge')) {
                $moisAvance = $invoice->getContract()->getMoisAvance();
                $montantAvanceTotal = $invoice->getContract()->getAvance();
                $chargeContrat = $invoice->getContract()->getCharge();
            } elseif ($invoice->getGroupedContract() && method_exists($invoice->getGroupedContract(), 'getMoisAvance') && method_exists($invoice->getGroupedContract(), 'getAvance') && method_exists($invoice->getGroupedContract(), 'getCharge')) {
                $moisAvance = $invoice->getGroupedContract()->getMoisAvance();
                $montantAvanceTotal = $invoice->getGroupedContract()->getAvance();
                $chargeContrat = $invoice->getGroupedContract()->getCharge();
            }
            
            if ($moisAvance !== null && $montantAvanceTotal !== null && $moisAvance > 0 && $montantAvanceTotal > 0 && $chargeContrat !== null) {
                // Calcul des charges avancées
                $chargesAvancees = $chargeContrat * $moisAvance;
                
                // Calcul du montant net d'avance (montant total - charges) - base de calcul pour la commission
                $montantAvanceNet = $montantAvanceTotal - $chargesAvancees;
                
                // Base de calcul pour la commission (montant net sans charges)
                $baseCalcul = $montantAvanceNet;
                
                // Calcul de la commission selon le mode si le mandat existe
                $commission = 0;
                $tvaCom = 0;
                if ($mandat && $mandat->getEtat() === Mandate::ETAT['VALIDE']) {
                    if ($mandat->getFacturation() === Mandate::FACTURATION['PRC']) {
                        // Commission en pourcentage
                        $commission = ($baseCalcul * $mandat->getCommission()) / 100;
                    } else {
                        // Commission fixe (MTN)
                        $commission = $mandat->getCommission();
                    }
                    
                    // Calcul de la TVA sur commission si applicable
                    if ($mandat->getTaxeCommission() === 'OUI') {
                        $prcTva = $agency->getSetting() ? $agency->getSetting()->getTva() : 18; // 18% par défaut
                        $tvaCom = ($commission * $prcTva) / 100;
                    }
                }
                
                // Calcul du montant à créditer au propriétaire (selon la configuration des charges)
                if ($mandat && $mandat->getEtat() === Mandate::ETAT['VALIDE']) {
                    // Si les charges sont au propriétaire, créditer le montant total avec charges
                    if ($mandat->getCharge() === 'PROPRIETAIRE') {
                        $montantFinalAvance = $montantAvanceTotal; // Montant total avec charges
                    } else {
                        // Si les charges sont à l'agence, créditer seulement le montant net (sans charges)
                        $montantFinalAvance = $montantAvanceNet;
                    }
                } else {
                    // Si pas de mandat, verser le montant total (comportement par défaut)
                    $montantFinalAvance = $montantAvanceTotal;
                }
                
                if ($montantFinalAvance > 0) {
                    if ($contract instanceof Contract) {
                        $libelleAvance = 'Versement des mois d\'avance (' . $moisAvance . ' mois) du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                    } else {
                        $locatives = null;
                        foreach ($groupedContract->getRentals() as $locative) {
                            $locatives .= ' - ' . $locative->getLibelle();
                        }
                        $libelleAvance = 'Versement des mois d\'avance (' . $moisAvance . ' mois) du contrat N° '.$groupedContract->getCode(). 'des locatives '.$locatives;
                    }
                    // Les mois d'avance sont crédités au propriétaire (montant total ou net selon charges)
                    $this->setOptionWallet(
                        $montantFinalAvance, $agency, null, $invoice, $walletO, $oldSoldeO, $libelleAvance, "LOYER", "CREDIT", $treasury, $dateO
                    );
                    
                    // Si le mandat existe, gérer la commission et la TVA en DEBIT séparés
                    if ($mandat && $mandat->getEtat() === Mandate::ETAT['VALIDE'] && $commission > 0) {
                        // Ajouter la commission au wallet de l'agence
                        if ($contract instanceof Contract) {
                            $libelleCommission = 'Commission (' . ($mandat->getFacturation() === Mandate::FACTURATION['PRC'] ? $mandat->getCommission() . '%' : $mandat->getCommission()) . ') sur les mois d\'avance (' . $moisAvance . ' mois) du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelleCommission = 'Commission (' . ($mandat->getFacturation() === Mandate::FACTURATION['PRC'] ? $mandat->getCommission() . '%' : $mandat->getCommission()) . ') sur les mois d\'avance (' . $moisAvance . ' mois) du contrat N° '.$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        // Créditer la commission à l'agence
                        $this->setOptionWallet(
                            $commission, $agency, null, $invoice, $walletA, $oldSoldeA, $libelleCommission, "COMMISSION", "CREDIT", $treasury, $dateO
                        );
                        
                        // Débiter la commission du propriétaire
                        $this->setOptionWallet(
                            $commission, $agency, null, $invoice, $walletO, $oldSoldeO, $libelleCommission, "COMMISSION", "DEBIT", $treasury, $dateO
                        );
                        
                        // Si la TVA sur commission est applicable et à la charge du propriétaire, la débiter séparément
                        if ($mandat->getTaxeCommission() === 'OUI' && $mandat->getTvaCommissionCharge() !== 'AGENCE' && $tvaCom > 0) {
                            $prcTva = $agency->getSetting() ? $agency->getSetting()->getTva() : 18;
                            if ($contract instanceof Contract) {
                                $libelleTva = "Prelevement de la tva sur commission (". $prcTva." %) pour les mois d'avance (" . $moisAvance . ' mois) du contrat N° '.$contract->getCode(). ' de la locative '.$contract->getRental()->getLibelle();
                            } else {
                                $locatives = null;
                                foreach ($groupedContract->getRentals() as $locative) {
                                    $locatives .= ' - ' . $locative->getLibelle();
                                }
                                $libelleTva = "Prelevement de la tva sur commission (". $prcTva." %) pour les mois d'avance (" . $moisAvance . ' mois) du contrat N° '.$groupedContract->getCode(). ' des locatives '.$locatives;
                            }
                            // Débiter la TVA sur commission du propriétaire
                            $this->setOptionWallet(
                                $tvaCom, $agency, null, $invoice, $walletO, $oldSoldeO, $libelleTva, "TVA_COMMISSION", "DEBIT", $treasury, $dateO
                            );
                        }
                    }
                    
                    // Si les charges sont à l'agence (et non au propriétaire), on les ajoute au wallet de l'agence
                    if ($mandat && $mandat->getCharge() !== 'PROPRIETAIRE' && $mandat->getCharge() !== null && $chargesAvancees > 0) {
                        if ($contract instanceof Contract) {
                            $libelleCharges = 'Versement des charges des mois d\'avance (' . $moisAvance . ' mois) du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelleCharges = 'Versement des charges des mois d\'avance (' . $moisAvance . ' mois) du contrat N° '.$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $chargesAvancees, $agency, null, $invoice, $walletA, $oldSoldeA, $libelleCharges, "LOYER", "CREDIT", $treasury, $dateO
                        );
                    }
                }
            }

            foreach ($invoice->getOptions() as $key => $item) {
                $montant = $item->getTotal();
                if ($item->getTotal() > 0) {
                    if ($item->getLibelle() === "Caution CIE / SODECI (25%)") {
                        // traitement des cautions CIE/SODECI
                        if ($contract instanceof Contract) {
                            $libelle = 'Versement de la caution CIE/SODECI du contrat N° '.$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = 'Versement de la caution CIE/SODECI du contrat N° '.$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Honoraire d'agence") {
                        // traitement des Honoraires d'agence
                        if ($contract instanceof Contract) {
                            $libelle = "Versement Honoraires d'agence du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = "Versement Honoraires d'agence du contrat N° ".$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Timbres fiscaux (légalisation bail)") {
                        // traitement des Honoraires d'agence
                        if ($contract instanceof Contract) {
                            $libelle = "Versement Timbres fiscaux (légalisation bail) du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = "Versement Timbres fiscaux (légalisation bail) du contrat N° ".$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Droit simple d'enregistrement (DS)" || $item->getLibelle() === "Droit d'enregistrement (2.5%)"|| $item->getLibelle() === "Droit d'enregistrement") {
                        // traitement des Droit d'enregistrement
                        if ($contract instanceof Contract) {
                            $libelle = "Versement Droit d'enregistrement du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = "Versement Droit d'enregistrement du contrat N° ".$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Frais de dossier (non remboursable)") {
                        // traitement des Droit d'enregistrement
                        if ($contract instanceof Contract) {
                            $libelle = "Versement frais de dossier d'enregistrement du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = "Versement frais de dossier d'enregistrement du contrat N° ".$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }elseif ($item->getLibelle() === "Frais d\'assurance (la compagnie au choix du client)") {
                        // traitement des Droit d'enregistrement
                        if ($contract instanceof Contract) {
                            $libelle = "Versement Frais d'assurance du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = "Versement Frais d'assurance du contrat N° ".$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
                        $this->setOptionWallet(
                            $montant, $agency, null, $invoice, $walletA, $oldSoldeA, $libelle, $item->getLibelle(), "CREDIT", $treasury, $dateO
                        );
                    }else {
                        // traitement des autres options de facture
                        if ($contract instanceof Contract) {
                            $libelle = "Versement ".$item->getLibelle()." du contrat N° ".$contract->getCode(). 'de la locative '.$contract->getRental()->getLibelle();
                        } else {
                            $locatives = null;
                            foreach ($groupedContract->getRentals() as $locative) {
                                $locatives .= ' - ' . $locative->getLibelle();
                            }
                            $libelle = "Versement ".$item->getLibelle()." du contrat N° ".$groupedContract->getCode(). 'des locatives '.$locatives;
                        }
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
        $contract = $invoice->getContract();
        $groupedContract = $invoice->getGroupedContract();
        $owner = null;
        $house = null;
        if ($contract) {
            $owner = $contract->getRental()->getHouse()->getOwner();
            $house = $contract->getRental()->getHouse();
        }

        if ($groupedContract) {
            $owner = $groupedContract->getOwner();
            $house = $groupedContract->getHouse();
        }
        $mandat = $house->getMandate();

        // je recupere le wallet de l'agence et le proprietaire concerner par la facture en question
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

        $montant = $invoice->getRent() && $invoice->getRent()->getType() !== Rent::TYPE['AVANCE'] ? $payment->getMontant() : $invoice->getMontant();
        $dateO = $payment->getCreatedAt();

        if($invoice && $invoice->getType() === Invoice::TYPE['LOYER']){
            // je verifie si le　mandat est valide
            if($mandat && $mandat->getEtat() === Mandate::ETAT['VALIDE']){
                $mois = $invoice->getRent()->getMois();

                // je traite le cas ou la commission de le loyer est en pourcentage
                if ($mandat->getFacturation() === Mandate::FACTURATION['PRC'] ) {
                    // commission que l agence encaisse
                    $commission = ($montant * $mandat->getCommission()) / 100;
                    // mise a jour du wallet de l'agence EN CREDIT
                    if ($contract instanceof Contract) {
                        $libelleA = 'Commission ('.$mandat->getCommission().' %) AGENCE, '.$mois. ','.$contract->getTenant()->getNom(). ': '.$contract->getRental()->getLibelle();
                    } else {
                        $locatives = null;
                        foreach ($groupedContract->getRentals() as $locative) {
                            $locatives .= ' - ' . $locative->getLibelle();
                        }
                        $libelleA = 'Commission ('.$mandat->getCommission().' %) AGENCE, '.$mois. ','.$groupedContract->getTenant()->getNom(). ': ' . $locatives;
                    }
                    $this->setOptionWallet(
                        $commission, $agency, $payment, $invoice, $walletA, $oldSoldeA, $libelleA, "COMMISSION", "CREDIT", $treasury, $dateO, $house
                    );

                    // mise a jour du wallet du proprietaire
                    if ($contract instanceof Contract) {
                        $libelleO = $mois. ', '.$contract->getTenant()->getNom(). ':'.$contract->getRental()->getLibelle();
                    } else {
                        $locatives = null;
                        foreach ($groupedContract->getRentals() as $locative) {
                            $locatives .= ' - ' . $locative->getLibelle();
                        }
                        $libelleO = $mois. ', '.$groupedContract->getTenant()->getNom(). ':'.$locatives;
                    }
                    $this->setOptionWallet(
                        $montant, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelleO, "LOYER", "CREDIT", $treasury, $dateO, $house
                    );

                    // mise a jour du wallet dU PROPRIETAIRE  EN DEBIT
                    if ($contract instanceof Contract) {
                        $libelle = 'Commission ('.$mandat->getCommission().' %) AGENCE, '.$mois. ','.$contract->getTenant()->getNom(). ':'.$contract->getRental()->getLibelle();
                    } else {
                        $locatives = null;
                        foreach ($groupedContract->getRentals() as $locative) {
                            $locatives .= ' - ' . $locative->getLibelle();
                        }
                        $libelle = 'Commission ('.$mandat->getCommission().' %) AGENCE, '.$mois. ','.$groupedContract->getTenant()->getNom(). ':'.$locatives;
                    }
                    $this->setOptionWallet(
                        $commission, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelle, "COMMISSION", "DEBIT", $treasury, $dateO, $house
                    );

                    if($mandat->getTva() !== Mandate::TVA['NON']){
                        $prcTva = $agency->getSetting()->getTva();
                        $tva = $prcTva > 0 ? ($commission * $prcTva) / 100 : 0;
                        if($prcTva > 0 && $tva > 0){
                            if ($contract instanceof Contract) {
                                $libelleTva = "Prelevement de la tva sur commission (". $prcTva." %) pour le ".$mois. ' du contrat N° '.$contract->getCode(). ' de la locative '.$contract->getRental()->getLibelle();
                            } else {
                                $locatives = null;
                                foreach ($groupedContract->getRentals() as $locative) {
                                    $locatives .= ' - ' . $locative->getLibelle();
                                }
                                $libelleTva = "Prelevement de la tva sur commission (". $prcTva." %) pour le ".$mois. ' du contrat N° '.$groupedContract->getCode(). ' des locatives '.$locatives;
                            }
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
                    if ($contract instanceof Contract) {
                        $libelleO = $mois. ', '.$contract->getTenant()->getNom(). ':'.$contract->getRental()->getLibelle();
                    } else {
                        $locatives = null;
                        foreach ($groupedContract->getRentals() as $locative) {
                            $locatives .= ' - ' . $locative->getLibelle();
                        }
                        $libelleO = $mois. ', '.$groupedContract->getTenant()->getNom(). ':'.$locatives;
                    }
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
     * @return Payment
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

        /** @var Payment $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
        $folderUuid = $payment->getFolder() ? $payment->getFolder()->getUuid() : null;
        if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->options as $item) {
            $tenant = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract()->getTenant() : $payment->getInvoice()->getShort()->getTenant();
            $this->add($payment, $data, $tenant, $data->montant, $payment->getInvoice());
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
                $this->deleteFolder($payment, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au paiement
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $payment->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($payment);
        $this->em->flush();
        return $payment;
    }

    /**
     * Supprimer un fichier
     * @param Payment $payment
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(Payment $payment, object $data, string $folderUuid)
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
        /** @var Payment $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
        /*if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déjà validé.",
                ["msg" => "Cet paiement a été déjà validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($payment->getStatus() === Payment::STATUS['CONFIRMER']) {
            throw new ExceptionApi(
                "Cet paiement a déjà été confirmé.",
                ["msg" => "Cet paiement a déjà été confirmé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($payment->getStatus() === Payment::REVERSE['OUI']) {
            throw new ExceptionApi(
                "Cet paiement a déjà été reversé.",
                ["msg" => "Cet paiement a déjà été reversé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }*/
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
    public function add(Payment $payment, object $data, Tenant $tenant, float $montant, Invoice $invoice)
    {
        $payment
            ->setMontant($montant)
            ->setMode($data->mode)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(Payment::EFFECTUE[$data->effectue])
            ->setEtat(Payment::ETAT['INVALIDE'])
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
            if ($item->getStatus() === Payment::STATUS['CONFIRMER']) {
                throw new ExceptionApi(
                    "Ce paiement a déjà été confirmé.",
                    ['msg' => "Ce paiement a déjà été confirmé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($item->getStatus() === Payment::STATUS['CONFIRMER']) {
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
            $owner = ($contract instanceof Contract) ? $contract->getRental()->getHouse()->getOwner() : $contract->getOwner();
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
            $check = $this->paymentRepository->findOneBy(['invoice' => $invoice, 'annuler' => Payment::ANNULER['NON'], 'etat' => Payment::ETAT['INVALIDE'], 'agency' => $agency]);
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
        $check = $this->paymentRepository->findOneBy(['invoice' => $invoice, 'etat' => Payment::ETAT['INVALIDE'], 'agency' => $agency]);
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
