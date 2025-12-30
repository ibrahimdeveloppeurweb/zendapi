<?php

namespace App\Manager\Client;

use App\Sms\TenantSms;
use App\Entity\Admin\User;
use App\Entity\Client\Day;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Manager\Extra\UploaderManager;
use App\Entity\Client\InvoiceRepayment;
use App\Entity\Client\PaymentRepayment;
use App\Entity\Client\Wallet;
use App\Entity\Client\OptionWallet;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\InvoiceRepaymentRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use App\Repository\Client\OptionWalletRepository;
use App\Sms\OwnerSms;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PaymentRepaymentManager
{
    private $em;
    /** @var User */
    private $user;
    private $ownerSms;
    private $dayRepository;
    private $fileRepository;
    private $uploaderManager;
    private $paymentRepository;
    private $invoiceRepository;
    private $treasuryRepository;
    private $optionWalletRepository;
    public function __construct(
        EntityManagerInterface $em,
        OwnerSms $ownerSms,
        DayRepository $dayRepository,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        TreasuryRepository $treasuryRepository,
        PaymentRepaymentRepository $paymentRepository,
        InvoiceRepaymentRepository $invoiceRepository,
        OptionWalletRepository $optionWalletRepository
    ) {
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->ownerSms = $ownerSms;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->paymentRepository = $paymentRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->optionWalletRepository = $optionWalletRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, Agency $agency)
    {
        /** @var PaymentRepayment[] $payments */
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
        $compte = PaymentRepayment::COMPTE['DEBIT'];
        foreach ($data->options as $item) {
            if ($item->checked === true) {
                $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);
                $this->checkRequirements($agency, $data, $item, false);

                $montant = count($tabs) == 1 ? $data->montant : $item->montant;
                $payment = new PaymentRepayment();
                $payment
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setTreasury($treasury)
                    ->setCompte($compte)
                    ->setFolderUuid(isset($data->folderUuid) && $data->folderUuid ? $data->folderUuid : null);
                $this->add($payment, $data, $montant);
                $this->em->persist($payment);
                $payments[] = $payment;
            }
        }
        $this->em->flush();
        return $payments;
    }

    public function validate($uuid, Agency $agency)
    {
        /** @var PaymentRepayment $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
        if ($payment->getEtat() === PaymentRepayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Ce paiement a été déja validé.",
                ["msg" => "Ce paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $invoice = $payment->getInvoice();
        $paye = $invoice->getPaye() + $payment->getMontant();
        $invoice->setEtat(($paye === $invoice->getMontant()) ? InvoiceRepayment::ETAT['SOLDE'] : InvoiceRepayment::ETAT['EN COURS']);
        $this->em->persist($invoice);

        // Récupérer le propriétaire via le reversement et débiter le wallet
        $repayment = $invoice->getRepayment();
        if ($repayment && $repayment->getOwner()) {
            $owner = $repayment->getOwner();
            $walletO = $owner->getWallet();
            if (!$walletO) {
                $walletO = new Wallet();
                $walletO->setType(Wallet::TYPE['OWNER']);
                $owner->setWallet($walletO);
                $this->em->persist($walletO);
            }
            
            $oldSoldeO = $walletO->getSolde();
            $montant = $payment->getMontant();
            $treasury = $payment->getTreasury();
            $dateO = $payment->getDate() ?: new \DateTime("now");
            $house = $repayment->getHouse();
            
            // Débiter le montant du wallet du propriétaire
            $libelle = 'Paiement reversement ' . $invoice->getLibelle() . ' - Facture N° ' . $invoice->getCode();
            
            $this->setOptionWallet(
                $montant, $agency, $payment, $invoice, $walletO, $oldSoldeO, $libelle, "REVERSEMENT", "DEBIT", $treasury, $dateO, $house
            );
        }

        if ($payment->getTreasury()) {
            $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $payment->getTreasury(), 'agency' => $agency]);
            $payment
                ->setStatus(PaymentRepayment::STATUS['CONFIRMER'])
                ->setDay($day);
        }
        $payment->setEtat(PaymentRepayment::ETAT['VALIDE']);
        $this->em->persist($payment);
        $this->em->flush();
        //Envoi d'SMS MAIL
        $this->ownerSms->repayment($payment);
        return $payment;
    }

    public function update($data, $uuid)
    {
        if ($data->montant <= 0) {
            throw new ExceptionApi(
                "Le montant ne peut être inferieur ou égal à 0.",
                ['msg' => "Le montant ne peut être inferieur ou égal à 0."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var PaymentRepayment $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
        $folderUuid = $payment->getFolder() ? $payment->getFolder()->getUuid() : null;
        if ($payment->getEtat() === PaymentRepayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->options as $item) {
            $this->add($payment, $data, $data->montant);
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


    public function deleteFolder($payment, $data, $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $payment->setFolder(null);
        } else {
            $payment->setFolderUuid($folderUuid);
        }
    }

    public function delete($data)
    {
        /** @var PaymentRepayment $payment */
        $payment = $this->paymentRepository->findOneByUuid($data);
        if ($payment->getEtat() === PaymentRepayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($payment);
        $this->em->flush();
        return $payment;
    }

    public function add($payment, $data, $montant)
    {
        $payment
            ->setMontant($montant)
            ->setMode($data->mode)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(PaymentRepayment::EFFECTUE[$data->effectue])
            ->setEtat(PaymentRepayment::ETAT['INVALIDE'])
            ->setTiers($data->tiers)
            ->setSource($data->source ? $data->source : null)
            ->setNumero($data->numero ? $data->numero : null);
    }

    public function checkRequirements($agency, $data, $item, $verif)
    {
        if ($verif) {
            if ($item->getStatus() === PaymentRepayment::STATUS['CONFIRMER']) {
                throw new ExceptionApi(
                    "Ce paiement a déjà ete confirmé.",
                    ['msg' => "Ce paiement a déjà ete confirmé."],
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
            if ($data->montant <= 0) {
                throw new ExceptionApi(
                    "Le montant ne peut être inferieur ou égal à 0.",
                    ['msg' => "Le montant ne peut être inferieur ou égal à 0."],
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
            $check = $this->paymentRepository->findOneBy(['invoice' => $invoice, 'etat' => PaymentRepayment::ETAT['INVALIDE'], 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi(
                    "La facture " . strtoupper($invoice->getLibelle()) . " à un paiement en attente de validation.",
                    ['msg' => "La facture " . $invoice->getLibelle() . " à un paiement en attente de validation."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getMontant() < $item->montant) {
                throw new ExceptionApi(
                    "Le montant de la facture est inferieur au montant saisie.",
                    ['msg' => "Le montant de la facture est inferieur au montant saisie."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($invoice->getEtat() === InvoiceRepayment::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    "La facture " . $invoice->getLibelle() . " à été déjà soldé.",
                    ['msg' => "La facture " . $invoice->getLibelle() . " à été déjà soldé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }

    /**
     * Mise à jour du wallet pour un reversement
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
            ->setInvoice(null) // Pas de facture normale pour un reversement
            ->setLibelle($libelle)
            ->setTreasury($treasury)
            ->setSoldeNewParent($parentNew)
            ->setSoldeOldParent($parentOld)
            ->setDate(new \DateTime('now'))
            ->setSoldeOld($wallet->getSolde());

        if($debitOrCredit === "CREDIT"){
            $optWallet->setCredit($montant);
        }else{
            $optWallet->setDebit($montant);
        }

        $wallet->setSolde($solde);
        $this->em->persist($wallet);

        // Type REVERSEMENT
        $optWallet->setType(OptionWallet::TYPE['AUTRE']);
        $wallet->setAutre($wallet->getAutre() + $montant);
        $optWallet->setAutre($wallet->getAutre() + $montant);

        $this->em->persist($wallet);
        $this->em->persist($optWallet);
    }
}
