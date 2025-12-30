<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Client\Tenant;
use App\Entity\Client\PaymentPreservation;
use App\Mailing\TenantMailing;
use App\Mailing\ProspectMailing;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Entity\Client\InvoicePreservation;
use App\Entity\Client\Contract;
use App\Entity\Client\Treasury;
use App\Entity\Client\Prospect;
use App\Exception\ExceptionApi;
use App\Entity\Client\Repayment;
use App\Entity\Client\Terminate;
use App\Entity\Client\ShortContract;
use App\Manager\Extra\UploaderManager;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\PaymentPreservationRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\InvoicePreservationRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\ShortContractRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PaymentReservationManager
{
    private $em;
    /** @var User */
    private $user;
    public $tenantSms;
    private $dayRepository;
    private $prospectMailing;
    private $fileRepository;
    private $uploaderManager;
    private $invoiceRepository;
    private $treasuryRepository;
    private $paymentPreservation;
    private $terminateRepository;
    private $prospectRepository;
    private $invoicePreservationRepository;
    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        ProspectMailing $prospectMailing,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TenantRepository $tenantRepository,
        TokenStorageInterface $tokenStorage,
        InvoiceRepository $invoiceRepository,
        TreasuryRepository $treasuryRepository,
        TerminateRepository $terminateRepository,
        ProspectRepository $prospectRepository,
        PaymentPreservationRepository $paymentPreservation,
        InvoicePreservationRepository $invoicePreservationRepository
    ) {
        $this->em = $em;
        $this->prospectMailing = $prospectMailing;
        $this->dayRepository = $dayRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->invoiceRepository = $invoiceRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->terminateRepository = $terminateRepository;
        $this->prospectRepository = $prospectRepository;
        $this->paymentPreservation = $paymentPreservation;
        $this->invoicePreservationRepository = $invoicePreservationRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return PaymentPreservation[]
     */
    public function create(object $data, Agency $agency)
    {
        /** @var PaymentPreservation[] $payments */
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
        foreach ($data->options as $item) {
            if ($item->checked === true) {
                /** @var InvoicePreservation $invoice */
                $invoice = $this->invoicePreservationRepository->findOneByUuid($item->uuid);
                /** @var Prospect $Prospect */
                $prospect = $this->prospectRepository->findOneByUuid($data->prospect);

                $montant = count($tabs) === 1 ? $data->montant : $item->montant;
                $payment = new PaymentPreservation();
                $payment
                    ->setAgency($agency)
                    ->setInvoicePreservation($invoice)
                    ->setTreasury($treasury)
                    ->setFolderUuid($data->folderUuid);
                $this->add($payment, $data, $prospect, $montant, $invoice);
                $this->em->persist($payment);
                $payments[] = $payment;                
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
        // foreach ($data as $item) {
        //     if ($data->type !== Invoice::TYPE['RESILIATION'] && $data->type !== Invoice::TYPE['ENTREE']) {
        //         if ($data->montant <= 0) {
        //             throw new ExceptionApi(
        //                 "Le montant ne peut être inférieur ou égal à 0.",
        //                 ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
        //                 Response::HTTP_UNPROCESSABLE_ENTITY
        //             );
        //         }
        //     }
        //     /** @var Invoice $invoice */
        //     $invoice = $this->invoiceRepository->findOneByUuid($item->invoice);
        //     if (!$invoice) {
        //         throw new ExceptionApi(
        //             "La facture est introuvable.",
        //             ['msg' => "La facture est introuvable."],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        //     if ($invoice->getEtat() === Invoice::ETAT['SOLDE']) {
        //         throw new ExceptionApi(
        //             "La facture  N°" . $invoice->getCode() . " à été déjà soldé.",
        //             ['msg' => "La facture  N°" . $invoice->getCode() . " à été déjà soldé."],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        //     if ($invoice->getContract()->getTerminate() !== null) {
        //         throw new ExceptionApi(
        //             "Ce contrat a une résiliation en cours dont le processus n'a pas encore été abouti.",
        //             ['msg' => "Ce contrat a une résiliation en cours dont le processus n'a pas encore été abouti."],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        //     /** @var PaymentPreservation $payment */
        //     $check = $this->paymentPreservation->findBy(['invoice' => $invoice, 'etat' => Payment::ETAT['INVALIDE'], 'agency' => $agency]);
        //     if ($check) {
        //         throw new ExceptionApi(
        //             "La facture N°" . $invoice->getCode() . " à un paiement en attente de validation.",
        //             ['msg' => "La facture N°" . $invoice->getCode() . " à un paiement en attente de validation."],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        //     if ($invoice->getMontant() < $item->montant) {
        //         throw new ExceptionApi(
        //             "Le montant de la facture N°" . $invoice->getCode() . " ne peut être inférieur au montant saisie.",
        //             ['msg' => "Le montant de la facture N°" . $invoice->getCode() . " ne peut être inférieur au montant saisie."],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        //     if ($item->montant > $invoice->getImpaye()) {
        //         throw new ExceptionApi(
        //             "Le montant versé ne peut être supérieur au montant impayé " . number_format($invoice->getImpaye(), 2, ',', ' ') . " de la facture N°" . $invoice->getCode() . ".",
        //             ['msg' => "Le montant versé ne peut être supérieur au montant impayé " . number_format($invoice->getImpaye(), 2, ',', ' ') . " de la facture N°" . $invoice->getCode() . "."],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        //     /** @var Invoice $invoice */
        //     $invoice = $this->invoiceRepository->findOneByUuid($item->invoice);
        //     $payment = new Payment();
        //     $payment
        //         ->setAgency($agency)
        //         ->setInvoice($invoice);
        //     $this->add($payment, $item, $invoice->getContract()->getTenant(), $item->montant, $invoice);
        //     $this->em->persist($payment);
        // }
        // $this->em->flush();
    }

    /**
     * Confirmer un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return PaymentPreservation[]
     */
    public function confirmate(object $data, Agency $agency)
    {
        /** @var PaymentPreservation[] $payments */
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
                /** @var paymentPreservation $payment */
                $payment = $this->paymentPreservation->findOneByUuid($item->uuid);
                $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);

                $payment
                    ->setTreasury($treasury)
                    ->setStatus(paymentPreservation::STATUS['CONFIRMER'])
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
     * @return PaymentPreservation[]
     */
    public function validate(string $uuid, Agency $agency)
    {
        $payment = $this->paymentPreservation->findOneByUuid($uuid);        
        if ($payment->getEtat() === PaymentPreservation::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Ce paiement a été déja validé.",
                ["msg" => "Ce paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $invoice = $payment->getInvoicePreservation();
        $paye = $invoice->getPaye() + $payment->getMontant();
        if ($paye > $invoice->getMontant()) {
            throw new ExceptionApi(
                "Le montant total des paiements sur cette facture ne peut excéder le montant total de la facture.",
                ["msg" => "Le montant total des paiements sur cette facture ne peut excéder le montant total de la facture."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        
        $invoice->setEtat(($paye === $invoice->getMontant()) ? InvoicePreservation::ETAT['SOLDE'] : InvoicePreservation::ETAT['EN COURS']);
        $this->em->persist($invoice);

        if ($payment->getTreasury()) {
            $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $payment->getTreasury(), 'agency' => $agency]);
            $payment
                ->setStatus(PaymentPreservation::STATUS['CONFIRMER'])
                ->setDay($day);
        }
        $payment->setEtat(PaymentPreservation::ETAT['VALIDE']);
        $this->em->persist($payment);
        $this->em->flush();

        $this->prospectMailing->payment($payment);
        return $payment;
    }

    /**
     * Modification d'un paiement
     * @param object $data
     * @param string $uuid
     * @throws ExceptionApi
     * @return PaymentPreservation
     */
    public function update(object $data, string $uuid)
    {
        if ($data->montant <= 0) {
            throw new ExceptionApi(
                "Le montant ne peut être inférieur ou égal à 0.",
                ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        /** @var PaymentPreservation $payment */
        $payment = $this->paymentPreservation->findOneByUuid($uuid);
        $folderUuid = $payment->getFolder() ? $payment->getFolder()->getUuid() : null;
        if ($payment->getEtat() === PaymentPreservation::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->options as $item) {
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);

            $this->add($payment, $data, $prospect, $data->montant, $payment->getInvoicePreservation());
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
     * @param PaymentPreservation $payment
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(PaymentPreservation $payment, object $data, string $folderUuid)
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
        /** @var PaymentPreservation $payment */
        $payment = $this->paymentPreservation->findOneByUuid($uuid);
        if ($payment->getEtat() === PaymentPreservation::ETAT['VALIDE']) {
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
        if ($payment->getStatus() === PaymentPreservation::REVERSE['OUI']) {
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
     * @param PaymentPreservation $payment
     * @param object $data
     * @param Prospect $prospect
     * @param float $montant
     * @param InvoicePreservation $invoice
     * @throws ExceptionApi
     * @return void
     */
    public function add(PaymentPreservation $payment, object $data, Prospect $prospect, float $montant, InvoicePreservation $invoice)
    {
        $payment
            ->setMontant($montant)
            ->setMode($data->mode)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(PaymentPreservation::EFFECTUE[$data->effectue])
            ->setEtat(PaymentPreservation::ETAT['INVALIDE'])
            ->setTiers(isset($data->tiers) && $data->tiers ? $data->tiers : $prospect->getNom())
            ->setSource(isset($data->source) && $data->source ? $data->source : null)
            ->setNumero(isset($data->numero) && $data->numero ? $data->numero : null);       
        $paye = $invoice->getPaye() + $payment->getMontant();
        if ($paye > $invoice->getMontant()) {
            throw new ExceptionApi(
                "Le montant total des paiements sur la facture " . $invoice->getLibelle() . " ne peut excéder le montant total de ladite facture.",
                ["msg" => "Le montant total des paiements sur la facture " . $invoice->getLibelle() . " ne peut excéder le montant total de ladite facture."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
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
            if ($item->getStatus() === PaymentPreservation::STATUS['CONFIRMER']) {
                throw new ExceptionApi(
                    "Ce paiement a déjà été confirmé.",
                    ['msg' => "Ce paiement a déjà été confirmé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($item->getStatus() === PaymentPreservation::STATUS['CONFIRMER']) {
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
    }

    /**
     * Validation WEB
     * @param Agency $agency
     * @param object $data
     * @param InvoicePreservation $invoice
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirementsWeb(Agency $agency, object $data, InvoicePreservation $invoice)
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
        $check = $this->paymentPreservation->findOneBy(['invoice' => $invoice, 'etat' => PaymentPreservation::ETAT['INVALIDE'], 'agency' => $agency]);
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
    }
}
