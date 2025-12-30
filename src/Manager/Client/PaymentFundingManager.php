<?php

namespace App\Manager\Client;

use App\Entity\Client\Day;
use App\Exception\ExceptionApi;
use App\Entity\Client\InvoiceFunding;
use App\Entity\Client\PaymentFunding;
use App\Manager\Extra\UploaderManager;
use App\Repository\Client\DayRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\InvoiceFundingRepository;
use App\Repository\Client\PaymentFundingRepository;

class PaymentFundingManager
{
    private $em;
    private $dayRepository;
    private $fileRepository;
    private $uploaderManager;
    private $treasuryRepository;
    private $invoiceFundingRepository;
    private $paymentFundingRepository;
    public function __construct(
        EntityManagerInterface $em,
        DayRepository $dayRepository,
        FileRepository $fileRepository,  
        UploaderManager $uploaderManager, 
        TreasuryRepository $treasuryRepository,
        InvoiceFundingRepository $invoiceFundingRepository,
        PaymentFundingRepository $paymentFundingRepository
    ){
        $this->em = $em;
        $this->dayRepository = $dayRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->treasuryRepository = $treasuryRepository;
        $this->invoiceFundingRepository = $invoiceFundingRepository;
        $this->paymentFundingRepository = $paymentFundingRepository;
    }

    public function create($data, $agency)
    {
        /** @var PaymentFunding[] $payments */
        $payments = [];
        $tabs = array_filter($data->options, function($option) { return $option->checked; });
        if (empty($tabs)) {
            throw new ExceptionApi("Veuillez selectionné au moins une facture pour effectué un paiment.",
                ['msg' => "Veuillez selectionné au moins une facture pour effectué un paiment."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        foreach ($data->options as $item) {
            if ($item->checked === true) {
                /** @var InvoiceFunding $invoice */
                $invoice = $this->invoiceFundingRepository->findOneByUuid($item->uuid);
                $this->checkRequirements($agency, $data, $item, false);
                
                $montant = count($tabs) == 1 ? $data->montant : $item->montant;    
                $payment = new PaymentFunding();
                $payment
                    ->setAgency($agency)
                    ->setInvoice($invoice)
                    ->setTreasury($treasury)
                    ->setFolderUuid(isset($data->folderUuid) && $data->folderUuid ? $data->folderUuid : null)
                ;
                $this->add($payment, $data,$montant);
                $this->em->persist($payment);
                $payments[] = $payment;
            }
        }

        $this->em->flush();
        return $payment;
    }

    public function validate($uuid, $agency)
    {
        /** @var PaymentFunding $payment */
        $payment = $this->paymentFundingRepository->findOneByUuid($uuid);
        if ($payment->getEtat() === PaymentFunding::ETAT['VALIDE']) {
            throw new ExceptionApi("Ce paiement a été déja validé.", 
            ["msg" => "Ce paiement a été déja validé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $invoice = $payment->getInvoice();
        $paye = $invoice->getPaye() + $payment->getMontant();
        $invoice->setEtat(($paye === $invoice->getMontant()) ? InvoiceFunding::ETAT['SOLDE'] : InvoiceFunding::ETAT['EN COURS']);
        $this->em->persist($invoice);

        if($payment->getTreasury()) {
            $day = $this->dayRepository->findOneBy(['etat' => Day::ETAT['ACTIF'], 'treasury' => $payment->getTreasury(), 'agency' => $agency]);
            $payment
                ->setStatus(PaymentFunding::STATUS['CONFIRMER'])
                ->setDay($day)
            ;
        }
        $payment->setEtat(PaymentFunding::ETAT['VALIDE']);
        $this->em->persist($payment);
        $this->em->flush();
        return $payment;
    }

    public function update($data, $uuid)
    {
        if ($data->montant <= 0) {
            throw new ExceptionApi("Le montant ne peut être inferieur ou égal à 0.",
                ['msg' => "Le montant ne peut être inferieur ou égal à 0."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        /** @var PaymentFunding $payment */
        $payment = $this->paymentFundingRepository->findOneByUuid($uuid);
        $folderUuid = $payment->getFolder() ? $payment->getFolder()->getUuid() : null; 
        if ($payment->getEtat() === PaymentFunding::ETAT['VALIDE']) {
            throw new ExceptionApi("Cet paiement a été déja validé.", 
            ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        foreach($data->options as $item){
            $this->add($payment, $data, $data->montant);
        }

        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du paiement
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        }else {
            if ($folderUuid) {
                // suppression complet du dossier du paiement
                $this->deleteFolder($payment, $data, $folderUuid);
            }else { 
                // pas de suppression donc liaison du dossier au paiement
                if (isset($data->folderUuid) && $data->folderUuid !==null && $data->folderUuid !== "DELETE") {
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
        }else {
            $payment->setFolderUuid($folderUuid);
        }
    }

    public function delete($data)
    {
        /** @var PaymentFunding $payment */
        $payment = $this->paymentFundingRepository->findOneByUuid($data);
        if ($payment->getEtat() !== PaymentFunding::ETAT['VALIDE']) {
            $this->em->remove($payment);
            $this->em->flush();
            return $payment;
        } else {
            throw new ExceptionApi("Cet paiement a déja été supprimé.", 
            ["msg" => "Cet paiement a déja été supprimé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function add($payment, $data,  $montant)
    {
        $payment
            ->setMontant($montant)
            ->setMode($data->mode)
            ->setDate(new \DateTime($data->date))
            ->setEffectue(PaymentFunding::EFFECTUE[$data->effectue])
            ->setEtat(PaymentFunding::ETAT['INVALIDE'])
            ->setTiers($data->tiers ? $data->tiers : null)
            ->setSource($data->source ? $data->source : null)
            ->setNumero($data->numero ? $data->numero : null)
        ;
    }

    public function checkRequirements($agency, $data, $item, $verif)
    { 
        if ($verif) {
            if ($item->getStatus() === PaymentFunding::STATUS['CONFIRMER']) {
                throw new ExceptionApi("Cet payment a déjà ete confirmer.",
                    ['msg' => "Cet payment a déjà ete confirmer."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (empty($data->options)) {
                throw new ExceptionApi("Veuillez selectionné au moins une paiment pour effectué une confirmation.",
                    ['msg' => "Veuillez selectionné au moins une paiment pour effectué une confirmation."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
        if (!$verif) {
            if ($data->montant <= 0) {
                throw new ExceptionApi("Le montant ne peut être inferieur ou égal à 0.",
                    ['msg' => "Le montant ne peut être inferieur ou égal à 0."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if (empty($data->options)) {
                throw new ExceptionApi("Veuillez selectionné au moins une facture pour effectué un paiement.",
                    ['msg' => "Veuillez selectionné au moins une facture pour effectué un paiement."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            /** @var InvoiceFunding $invoice */
            $invoice = $this->invoiceFundingRepository->findOneByUuid($item->uuid);
            /** @var PaymentFunding $payment */
            $check = $this->paymentFundingRepository->findBy(['invoice' => $invoice, 'etat' => PaymentFunding::ETAT['INVALIDE'], 'agency' => $agency]);
            if ($check) {
                throw new ExceptionApi("La facture ". strtoupper($invoice->getLibelle()) ." à un paiement en attente de validation.",
                    ['msg' => "La facture ". $invoice->getLibelle() ."à un paiement en attente de validation."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if ($invoice->getMontant() < $item->montant) {
                throw new ExceptionApi("Le montant de la facture est inferieur au montant saisie.",
                    ['msg' => "Le montant de la facture est inferieur au montant saisie."], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if ($invoice->getEtat() === InvoiceFunding::ETAT['SOLDE']) {
                throw new ExceptionApi("La facture ". $invoice->getLibelle() . " à été déjà soldé.",
                    ['msg' => "La facture ". $invoice->getLibelle() . " à été déjà soldé."], Response::HTTP_UNPROCESSABLE_ENTITY);
            } 
        }
    }
}
