<?php

namespace App\Manager\Billing;

use App\Entity\Admin\Bill;
use App\Entity\Admin\PaymentBill;
use App\Utils\TypeVariable;

use App\Services\BillingService;
use App\Entity\Billing\Transaction;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\PaymentBillRepository;
use App\Repository\Billing\TransactionRepository;

class AgencyManager {

    private $billingService;
    private $paymentBillRepository;
    private $transactionRepository;
    private $em;
    
    public function __construct(
        BillingService $billingService,
        PaymentBillRepository $paymentBillRepository,
        TransactionRepository $transactionRepository,
        EntityManagerInterface $em
    ) {
        $this->billingService = $billingService;
        $this->paymentBillRepository = $paymentBillRepository;
        $this->transactionRepository = $transactionRepository;
        $this->em = $em;
    }

    public function payment($data) {
        $transaction = null;
        $transactionFromBilling = null;
        
        if (isset($data->transactionId) && TypeVariable::is_not_null($data->transactionId)) {
            $transactionFromBilling = $this->billingService->retrieveCheckout([
                'transactionId' => $data->transactionId,
                'operator' => 'orange'
            ]);
        }

        if ($transactionFromBilling) {
            $reference = json_decode($transactionFromBilling['reference']);
            $transaction = $this->transactionRepository->findOneByUuid($reference['transactionUuid']);
            $payment = $this->paymentBillRepository->findOneByUuid($reference['paymentUuid']);

            $transaction
                ->setReference($data->transactionId)
                ->setStatus(Transaction::STATUS[$transactionFromBilling['paymentStatus']])
            ;
            
            $payment
                ->setEtat(PaymentBill::ETAT['VALIDE'])
                ->setStatus(PaymentBill::STATUS['CONFIRMER'])
            ;

            $this->em->persist($payment);

            $this->checkAndUpdateStatus($payment);

            $this->em->flush();
        }

        return $transaction;
    }

    public function checkAndUpdateStatus(PaymentBill $payment)
    {
        $total = 0;

        $bill = $payment->getBill();

        foreach ($bill->getPayments() as $payment) {
            if ($payment->getEtat() === PaymentBill::ETAT['VALIDE'] && $payment->getStatus() === PaymentBill::STATUS['CONFIRMER']) {
                $total += $payment->getMontant();
            }
        }

        $etat = Bill::ETAT['ATTENTE'];

        if ($total === $bill->getMontant()) {
            $etat = Bill::ETAT['SOLDE'];
        } else {
            $etat = Bill::ETAT['EN COURS'];
        }
        
        if ($total === 0) {
            $etat = Bill::ETAT['ATTENTE'];
        }

        $bill->setEtat($etat);

        $this->em->persist($bill);
    }
}