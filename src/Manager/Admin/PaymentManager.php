<?php

namespace App\Manager\Admin;

use App\Sms\AdminSms;
use App\Entity\Admin\Bill;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Entity\Admin\PaymentBill;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\BillRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\PaymentBillRepository;

class PaymentManager
{
    private $em;
    private $billRepository;
    private $paymentRepository;
    public function __construct(
        EntityManagerInterface $em,
        BillRepository $billRepository,
        PaymentBillRepository $paymentRepository
    ) {
        $this->em = $em;
        $this->billRepository = $billRepository;
        $this->paymentRepository = $paymentRepository;
    }

    public function create($data)
    {
        /** @var PaymentBill[] $payments */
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
        foreach ($data->options as $item) {
            if ($item->checked === true) {
                $bill = $this->billRepository->findOneByUuid($item->uuid);
                $this->checkRequirements($data, $item);

                $montant = count($tabs) == 1 ? $data->montant : $item->montant;
                $payment = new PaymentBill();
                $payment->setBill($bill);
                $this->add($payment, $data, $montant);
                $this->em->persist($payment);
                $payments[] = $payment;
            }
        }
        $this->em->flush();
        return $payments;
    }

    public function validate($uuid)
    {
        /** @var PaymentBill $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
        if ($payment->getEtat() === PaymentBill::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Ce paiement a été déja validé.",
                ["msg" => "Ce paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $bill = $payment->getBill();
        $paye = $bill->getPaye() + $payment->getMontant();
        $bill->setEtat(($paye === $bill->getMontant()) ? Bill::ETAT['SOLDE'] : Bill::ETAT['EN COURS']);
        $this->em->persist($bill);

        $agency = $bill->getAgency();
        if ($agency === Agency::ETAT['INACTIF']) {
            $agency->setEtat(Agency::ETAT['ACTIF']);
            $this->em->persist($agency);
        }

        $payment->setEtat(PaymentBill::ETAT['VALIDE']);
        $this->em->persist($payment);
        $this->em->flush();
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
        /** @var PaymentBill $payment */
        $payment = $this->paymentRepository->findOneByUuid($uuid);
        if ($payment->getEtat() === PaymentBill::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet paiement a été déja validé.",
                ["msg" => "Cet paiement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        foreach ($data->options as $item) {
            $this->add($payment, $data, $data->montant);
        }
        $this->em->flush();
        return $payment;
    }

    public function delete($data)
    {
        /** @var PaymentBill $payment */
        $payment = $this->paymentRepository->findOneByUuid($data);
        if ($payment->getEtat() === PaymentBill::ETAT['VALIDE']) {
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
            ->setEffectue(PaymentBill::EFFECTUE[$data->effectue])
            ->setEtat(PaymentBill::ETAT['INVALIDE'])
            ->setTiers($data->tiers)
            ->setSource($data->source ? $data->source : null)
            ->setNumero($data->numero ? $data->numero : null)
            ->setFolderUuid($data->folderUuid);
    }

    public function webFirstPayment($bill, $contact)
    {
        $payment = new PaymentBill();
        $payment->setBill($bill);
        $payment
            ->setMontant($bill->getMontant())
            ->setMode(PaymentBill::MODE['MOBILE MONEY'])
            ->setDate(new \DateTime())
            ->setEffectue(PaymentBill::EFFECTUE['LUI MEME'])
            ->setEtat(PaymentBill::ETAT['VALIDE'])
            ->setTiers(null)
            ->setSource(null)
            ->setNumero($contact);
        $this->em->persist($payment);
        return $payment;
    }

    public function checkRequirements($data, $item)
    {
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
        $bill = $this->billRepository->findOneByUuid($item->uuid);
        $check = $this->paymentRepository->findOneBy(['bill' => $bill, 'etat' => PaymentBill::ETAT['INVALIDE']]);
        if ($check) {
            throw new ExceptionApi(
                "La facture " . strtoupper($bill->getLibelle()) . " à un paiement en attente de validation.",
                ['msg' => "La facture " . $bill->getLibelle() . " à un paiement en attente de validation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($bill->getMontant() < $item->montant) {
            throw new ExceptionApi(
                "Le montant de la facture est inferieur au montant saisie.",
                ['msg' => "Le montant de la facture est inferieur au montant saisie."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($bill->getEtat() === Bill::ETAT['SOLDE']) {
            throw new ExceptionApi(
                "La facture " . $bill->getLibelle() . " à été déjà soldé.",
                ['msg' => "La facture " . $bill->getLibelle() . " à été déjà soldé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
