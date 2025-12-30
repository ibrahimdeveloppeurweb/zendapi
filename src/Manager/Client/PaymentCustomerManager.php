<?php

namespace App\Manager\Client;

use App\Sms\CustomerSms;
use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Client\Treasury;
use App\Entity\Client\Customer;
use App\Mailing\CustomerMailing;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\AdvanceFolder;
use App\Entity\Client\EcheanceFolder;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\FolderTerminate;
use App\Entity\Client\PaymentCustomer;
use App\Manager\Extra\UploaderManager;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\AdvanceFolderRepository;
use App\Repository\Client\InvoiceFolderRepository;
use App\Repository\Client\EcheanceFolderRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\FolderTerminateRepository;
use App\Repository\Client\PaymentCustomerRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PaymentCustomerManager
{
    private $em;
    /** @var User */
    private $user;
    private $customerSms;
    private $dayRepository;
    private $fileRepository;
    private $customerMailing;
    private $uploaderManager;
    private $folderRepository;
    private $advanceRepository;
    private $echeanceRepository;
    private $customerRepository;
    private $treasuryRepository;
    private $repaymentRepository;
    private $invoiceFolderRepository;
    private $folderTerminateRepository;
    private $paymentCustomerRepository;
    public function __construct(
        CustomerSms $customerSms,
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        CustomerMailing $customerMailing,
        TokenStorageInterface $tokenStorage,
        CustomerRepository $customerRepository,
        TreasuryRepository $treasuryRepository,
        RepaymentRepository $repaymentRepository,
        FolderCustomerRepository $folderRepository,
        AdvanceFolderRepository $advanceRepository,
        EcheanceFolderRepository $echeanceRepository,
        InvoiceFolderRepository $invoiceFolderRepository,
        PaymentCustomerRepository $paymentCustomerRepository,
        FolderTerminateRepository $folderTerminateRepository
    ) {
        $this->em = $em;
        $this->customerSms = $customerSms;
        $this->dayRepository = $dayRepository;
        $this->fileRepository = $fileRepository;
        $this->customerMailing = $customerMailing;
        $this->uploaderManager = $uploaderManager;
        $this->folderRepository = $folderRepository;
        $this->advanceRepository = $advanceRepository;
        $this->echeanceRepository = $echeanceRepository;
        $this->customerRepository = $customerRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->invoiceFolderRepository = $invoiceFolderRepository;
        $this->folderTerminateRepository = $folderTerminateRepository;
        $this->paymentCustomerRepository = $paymentCustomerRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return PaymentCustomer[]
     */
    public function create(object $data, Agency $agency)
    {
        /** @var PaymentCustomer[] $payments */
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
        $folder = $this->folderRepository->findOneByUuid($data->folder);
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        $compte = PaymentCustomer::COMPTE['CREDIT'];
        if ($folder->getTerminate()) {
            if ($folder->getTerminate()->getSigne() === FolderTerminate::SIGNE['POSITIF']) {
                $compte = PaymentCustomer::COMPTE['DEBIT'];
            }
            if ($folder->getTerminate()->getSigne() === FolderTerminate::SIGNE['NEGATIF']) {
                $compte = PaymentCustomer::COMPTE['CREDIT'];
            }
        } else {
            if ($folder->getInvoice()->getRembourser() > 0) {
                $compte = PaymentCustomer::COMPTE['DEBIT'];
            } else {
                $compte = PaymentCustomer::COMPTE['CREDIT'];
            }
        }
        foreach ($data->options as $item) {
            if ($item->checked === true) {
                /** @var InvoiceFolder $invoice */
                $invoice = $this->invoiceFolderRepository->findOneByUuid($item->uuid);
                /** @var Customer $customer */
                $customer = $this->customerRepository->findOneByUuid($data->customer);
                $this->checkRequirements($invoice, $agency, $data, $item, false);

                $montant = count($tabs) == 1 ? $data->montant : $item->montant;
                $payment = new PaymentCustomer();
                $payment
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setTreasury($treasury)
                    ->setCompte($compte)
                    ->setFolderUuid($data->folderUuid);
                $this->add($payment, $data, $customer, $montant);
                $this->em->persist($payment);
                $payments[] = $payment;

                // 1: on verifie si la facture est soldé (le montant du payment + le déjà paye de la facture)
                $solde = $data->montant + $invoice->getPaye();
                if ($solde > $invoice->getMontant()) {
                    throw new ExceptionApi(
                        "Le montant total des paiements sur la facture " . $invoice->getLibelle() . " ne peut excéder le montant total de ladite facture.",
                        ["msg" => "Le montant total des paiements sur la facture " . $invoice->getLibelle() . " ne peut excéder le montant total de ladite facture."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
                if ($folder->getModalite() === FolderCustomer::MODALITE['ECHEANCE']) {
                    foreach ($data->echeanceFolders as $item) {
                        /** @var EcheanceFolder $echeance */
                        $echeance = $this->echeanceRepository->findOneByUuid($item->uuid);
                        if ($solde === $invoice->getMontant()) {
                            $echeance->setEtat(EcheanceFolder::ETAT['PAYE']);
                        } else if ($item->checked === true) {
                            $echeance->setEtat(EcheanceFolder::ETAT['PAYE']);
                        }
                        $this->em->persist($echeance);
                    }
                } elseif ($folder->getModalite() === FolderCustomer::MODALITE['AVANCEMENT']) {
                    foreach ($data->avanceFolders as $item) {
                        /** @var AdvanceFolder $advance */
                        $advance = $this->advanceRepository->findOneByUuid($item->uuid);
                        if ($solde === $invoice->getMontant()) {
                            $advance->setEtat(AdvanceFolder::ETAT['PAYE']);
                        } else if ($item->checked === true) {
                            $advance->setEtat(AdvanceFolder::ETAT['PAYE']);
                        }
                        $this->em->persist($advance);
                    }
                }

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
                        $invoice->setEtat(($paye === $invoice->getMontant()) ? InvoiceFolder::ETAT['SOLDE'] : InvoiceFolder::ETAT['EN COURS']);
                        $this->em->persist($invoice);
                        $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);
                        $payment
                            ->setStatus(PaymentCustomer::STATUS['CONFIRMER'])
                            ->setEtat(PaymentCustomer::ETAT['VALIDE'])
                            ->setDay($day);
                    }
                }
            }
        }
        $this->em->flush();
        return $payments;
    }

    public function import(object $data, Agency $agency)
    {
        foreach ($data as $item) {
            if ($item->montant <= 0) {
                throw new ExceptionApi(
                    "Le montant ne peut être inférieur ou égal à 0.",
                    ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            /** @var InvoiceFolder $invoice */
            $invoice = $this->invoiceFolderRepository->findOneByUuid($item->invoice);
            if (!$invoice) {
                throw new ExceptionApi(
                    "La facture est introuvable.",
                    ['msg' => "La facture est introuvable."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getEtat() === InvoiceFolder::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    "La facture  N°" . $invoice->getCode() . " à été déjà soldé.",
                    ['msg' => "La facture  N°" . $invoice->getCode() . " à été déjà soldé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            /** @var PaymentCustomer $payment */
            $check = $this->paymentCustomerRepository->findBy(['invoice' => $invoice, 'etat' => PaymentCustomer::ETAT['INVALIDE'], 'agency' => $agency]);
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
            /** @var InvoiceFolder $invoice */
            $invoice = $this->invoiceFolderRepository->findOneByUuid($item->invoice);
            $payment = new PaymentCustomer();
            $payment
                ->setAgency($agency)
                ->setInvoice($invoice);
            $this->add($payment, $item, $invoice->getFolder()->getCustomer(), $item->montant);
            $this->em->persist($payment);
        }
        $this->em->flush();
    }

    /**
     * Confirmer un paiement
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return PaymentCustomer[]
     */
    public function confirmate(object $data, Agency $agency)
    {
        /** @var PaymentCustomer[] $payments */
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
                $payment = $this->paymentCustomerRepository->findOneByUuid($item->uuid);
                $this->checkRequirements($payment->getInvoice(), $agency, $data, $payment, true);
                $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $treasury, 'agency' => $agency]);

                $payment
                    ->setTreasury($treasury)
                    ->setStatus(PaymentCustomer::STATUS['CONFIRMER'])
                    ->setDay($day);
                $this->em->persist($payment);
            }
        }

        $this->em->flush();
        return $payments;
    }

    /**
     * Valider un paiement
     * @param string $uuid
     * @param Agency $agency
     * @return PaymentCustomer
     */
    public function validate( $data, Agency $agency): array
    {
        

        $row = [];
        foreach ($data->checkedAll as  $item) {
            /** @var PaymentCustomer $payment */            
            $payment = $this->paymentCustomerRepository->findOneByUuid($item->uuid);
            if ($payment->getEtat() === PaymentCustomer::ETAT['VALIDE']) {
                throw new ExceptionApi(
                    "Ce paiement a été déja validé.",
                    ["msg" => "Ce paiement a été déja validé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $invoice = $payment->getInvoice();
            $paye = $invoice->getPaye() + $payment->getMontant();
            $invoice->setEtat(($paye === $invoice->getMontant()) ? InvoiceFolder::ETAT['SOLDE'] : InvoiceFolder::ETAT['EN COURS']);
            $this->em->persist($invoice);
    
            if ($payment->getTreasury()) {
                $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $payment->getTreasury(), 'agency' => $agency]);
                $payment
                    ->setStatus(PaymentCustomer::STATUS['CONFIRMER'])
                    ->setDay($day);
            }
            if ($payment->getCompte() === PaymentCustomer::COMPTE['DEBIT'] && $payment->getInvoice()->getFolder()->getMutate()) {
                $invoice = $payment->getInvoice();
                $invoice
                    ->setEtat(InvoiceFolder::ETAT['SOLDE'])
                    ->setEtatR(InvoiceFolder::REMBOURSER['REMBOURSER']);
                $this->em->persist($invoice);
            }
            $payment->setEtat(PaymentCustomer::ETAT['VALIDE']);
            $this->em->persist($payment);
            $row[] = $payment;
        }
      
        $this->em->flush();
        //Email / SMS
        foreach ($row as $payment) {
            $this->customerSms->payment($payment);
            $this->customerMailing->payment($payment);
        }
        return $row;
    }

    /**
     * Modifier un paiement
     * @param object $data
     * @param string $uuid
     * @throws ExceptionApi
     * @return PaymentCustomer
     */
    public function update(object $data, string $uuid): PaymentCustomer
    {
        if ($data->montant <= 0) {
            throw new ExceptionApi(
                "Le montant ne peut être inferieur ou égal à 0.",
                ['msg' => "Le montant ne peut être inferieur ou égal à 0."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var PaymentCustomer $payment */
        $payment = $this->paymentCustomerRepository->findOneByUuid($uuid);
        $folderUuid = $payment->getFolder() ? $payment->getFolder()->getUuid() : null;
        if ($payment->getEtat() === PaymentCustomer::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->options as $item) {
            $customer = $payment->getInvoice()->getFolder()->getCustomer();
            $this->add($payment, $data, $customer, $data->montant);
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
     * @param PaymentCustomer $payment
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(PaymentCustomer $payment, object $data, string $folderUuid)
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
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function delete(object $data)
    {
        /** @var PaymentCustomer $payment */
        $payment = $this->paymentCustomerRepository->findOneByUuid($data);
        if (!$payment) {
            throw new ExceptionApi(
                "Ce paiement est introuvable.",
                ["msg" => "Ce paiement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($payment->getEtat() !== PaymentCustomer::ETAT['VALIDE']) {
            $this->em->remove($payment);
            $this->em->flush();
            return $payment;
        } else {
            throw new ExceptionApi(
                "Ce paiement ne peut être supprimé.",
                ["msg" => "Ce paiement ne peut être supprimé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Add function
     * @param PaymentCustomer $payment
     * @param object $data
     * @param Customer $customer
     * @param float $montant
     * @return void
     */
    public function add(PaymentCustomer $payment, object $data, Customer $customer, float $montant)
    {
        $payment
            ->setMontant($montant)
            ->setMode($data->mode)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(PaymentCustomer::EFFECTUE[$data->effectue])
            ->setEtat(PaymentCustomer::ETAT['INVALIDE'])
            ->setTiers(isset($data->tiers) && $data->tiers ? $data->tiers : $customer->getNom())
            ->setSource(isset($data->source) && $data->source ? $data->source : null)
            ->setNumero(isset($data->numero) && $data->numero ? $data->numero : null)
            ->setFolderUuid(isset($data->folderUuid) && $data->folderUuid ? $data->folderUuid : null);
    }

    /**
     * Validation
     * @param InvoiceFolder $invoice
     * @param Agency $agency
     * @param object $data
     * @param [type] $item
     * @param boolean $verif
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(InvoiceFolder $invoice, Agency $agency, object $data, $item, bool $verif)
    {
        $terminate = $this->folderTerminateRepository->findOneByFolder($invoice->getFolder());
        if ($terminate && $terminate->getEtat() === FolderTerminate::ETAT['INVALIDE']) {
            throw new ExceptionApi(
                "Ce dossier fait l'objet d'une résiliation, elle ne peut donc faire l'objet d'un paiement présentement.",
                ['msg' => "Ce dossier fait l'objet d'une résiliation, elle ne peut donc faire l'objet d'un paiement présentement."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($verif) {
            if ($item->getStatus() === PaymentCustomer::STATUS['CONFIRMER']) {
                throw new ExceptionApi(
                    "Cet payment a déjà ete confirmer.",
                    ['msg' => "Cet payment a déjà ete confirmer."],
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
            $motif = $invoice->getFolder() ? $invoice->getFolder()->getMotif() : $invoice->getTerminate()->getFolder()->getMotif();
            if ($motif === FolderCustomer::MOTIF["PROPRIETAIRE"]) {
                $check = $this->repaymentRepository->findByOwner($invoice->getFolder(), $agency);
                if ($check) {
                    throw new ExceptionApi(
                        "Vous ne pouvez effectuer de paiement sur ce contrat, car il y'a un reversement en attente de validation sur ce bien.",
                        ['msg' => "Vous ne pouvez effectuer de paiement sur ce contrat, car il y'a un reversement en attente de validation sur ce bien."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
            if ($data->montant <= 0) {
                throw new ExceptionApi(
                    "Le montant ne peut être inférieur ou égal à 0.",
                    ['msg' => "Le montant ne peut être inférieur ou égal à 0."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if (empty($data->options)) {
                throw new ExceptionApi(
                    "Veuillez selectionné au moins une facture pour effectuer un paiement.",
                    ['msg' => "Veuillez selectionné au moins une facture pour effectuer un paiement."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            /** @var InvoiceFolder $invoice */
            $invoice = $this->invoiceFolderRepository->findOneByUuid($item->uuid);
            if (!$invoice) {
                throw new ExceptionApi(
                    "La facture est introuvable.",
                    ['msg' => "La facture est introuvable."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            /** @var PaymentCustomer $payment */
            $check = $this->paymentCustomerRepository->findBy(['invoice' => $invoice, 'etat' => PaymentCustomer::ETAT['INVALIDE'], 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi(
                    "La facture " . strtoupper($invoice->getLibelle()) . " à un paiement en attente de validation.",
                    ['msg' => "La facture " . $invoice->getLibelle() . "à un paiement en attente de validation."],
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
            if ($invoice->getEtat() === InvoiceFolder::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    "La facture " . $invoice->getLibelle() . " à été déjà soldé.",
                    ['msg' => "La facture " . $invoice->getLibelle() . " à été déjà soldé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $customer = $this->customerRepository->findOneByUuid($data->customer);
            if ($customer->getAgency() !== $this->user->getAgency()) {
                throw new ExceptionApi(
                    "Vous n'avez pas accès à cette ressource.",
                    ['msg' => "Vous n'avez pas accès à cette ressource."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
