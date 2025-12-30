<?php

namespace App\Billing;

use App\Sms\TenantSms;
use App\Utils\Fonctions;
use App\Entity\Admin\Agency;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Services\BillingService;
use App\Entity\Billing\Transaction;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\InvoiceRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Billing\TransactionRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TenantBilling
{
    private $em;
    /** @var User */
    private $user;
    private $tenantSms;
    private $fonctions;
    private $adminSetting;
    private $billingService;
    private $invoiceRepository;
    private $settingRepository;
    private $transactionRepository;
    private $treasuryRepository;
    public function __construct(
        Fonctions $fonctions,
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        BillingService $billingService,
        InvoiceRepository $invoiceRepository,
        SettingRepository $settingRepository,
        TransactionRepository $transactionRepository,
        TokenStorageInterface $tokenStorageInterface,
        TreasuryRepository $treasuryRepository
    ) {
        $this->fonctions = $fonctions;
        $this->billingService = $billingService;
        $this->invoiceRepository = $invoiceRepository;
        $this->em = $em;
        $this->settingRepository = $settingRepository;
        $this->adminSetting = $this->settingRepository->findOneByAgency(null);
        $this->transactionRepository = $transactionRepository;
        if ($tokenStorageInterface->getToken()) {
            $this->user = $tokenStorageInterface->getToken()->getUser();
        }
        $this->tenantSms = $tenantSms;
        $this->treasuryRepository = $treasuryRepository;
    }

    /**
     * Ajout d'une transaction
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function transaction(object $data)
    {
        $this->checkRequirements($data);
        $amount = $data->amount ? $data->amount : 0;
        $invoices = [];
        foreach ($data->invoicesUuids as $uuid) {
            $invoice = $this->invoiceRepository->findOneByUuid($uuid);
            $invoices[] = $invoice;

            if (!$invoice) {
                throw new ExceptionApi(
                    'Facture introuvable, impossible de continuer la transaction.',
                    ['msg' => 'Facture introuvable, impossible de continuer la transaction.']
                );
            }

            if ($invoice->getEtat() === Invoice::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    'La facture ' . $invoice->getLibelle() . ' a déjà été soldée, impossible de continuer la transaction.',
                    ['msg' => 'La facture ' . $invoice->getLibelle() . ' a déjà été soldée, impossible de continuer la transaction.']
                );
            }
        }

        if (count($invoices) > 1) {
            foreach ($invoices as $invoice) {
                $amount += $invoice->getMontant();
            }
        }

        //Calcul des frais en fontion de l'operateur
        $fees = $this->fonctions->fee($data->operator, $data->amount);

        /** @var Agency $agency */
        $agency = $invoices[0]->getAgency();
        $transaction = new Transaction();
        $transaction
            ->setAgency($agency)
            ->setAmount($amount)
            ->setFees($fees)
            ->setRepayment($amount)
            ->setOperator(Transaction::OPERATOR[$data->operator])
            ->setConcern(Transaction::CONCERN['TENANT'])
            ->setType(Transaction::TYPE['PAYMENT']);

        foreach ($invoices as $invoice) {
            $transaction->addInvoice($invoice);
            $this->em->persist($invoice);
        }

        $this->em->persist($transaction);
        $this->em->flush();

        $data = [
            'amount' => intval(ceil(($amount + $fees))),
            'mobile' => $data->mobile,
            'operator' => $data->operator,
            'platform' => 'ZENAPI',
            'reference' => addslashes(json_encode([
                'transactionUuid' => $transaction->getUuid(),
                'invoicesUuids' => $data->invoicesUuids
            ])),
            'otp' => isset($data->otp) ? $data->otp : null,
            'channel' => 'tpe',
            'successUrl' => isset($data->successUrl) ? $data->successUrl : null,
            'errorUrl' => isset($data->errorUrl) ? $data->errorUrl : null,
            'countryCode' => isset($data->countryCode) ? $data->countryCode : "CI"
        ];

        $checkout = $this->billingService->checkout(json_decode(json_encode($data)));
        $transaction->setReference($checkout['checkoutId']);
        $this->em->persist($transaction);
        $this->em->flush();

        $clientReference = json_decode(stripslashes($checkout['clientReference']));
        $checkout['clientReference'] = json_encode($clientReference);
        return $checkout;
    }

    /**
     * Ajouter un paiement
     * @param array $checkout
     * @return void
     */
    public function payment(array $checkout)
    {
        $reference = json_decode($checkout['clientReference']);
        $invoices = [];
        $transaction = $this->transactionRepository->findOneByUuid($reference->transactionUuid);
        foreach ($reference->invoicesUuids as $uuid) {
            $invoices[] = $this->invoiceRepository->findOneByUuid($uuid);
        }

        /** @var Agency $agency */
        $agency = $invoices[0]->getAgency();
        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['FAILED'])) {
            $transaction
                ->setReference($checkout['checkoutId'])
                ->setStatus(Transaction::STATUS['FAILED']);
        }

        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['SUCCEEDED'])) {
            $mode = $checkout['operator'] === "debitcard" ? Payment::MODE['CARTE'] : Payment::MODE[strtoupper($checkout['operator'])];
            foreach ($invoices as $invoice) {
                $treasury = $this->treasuryRepository->findOneByAgency($agency);
                $payment = new Payment();
                $payment
                    ->setInvoice($invoice)
                    ->setMode($mode)
                    ->setCree(Payment::CREE['MOBILE'])
                    ->setEffectue(Payment::EFFECTUE['LUI MEME'])
                    ->setCompte(Payment::COMPTE['CREDIT'])
                    ->setMontant($checkout['amount'])
                    ->setDate(new \DateTime($checkout['transactionDate']))
                    ->setTiers($this->user ? $this->user->getNom() : null)
                    ->setSource(strtoupper($checkout['operator']))
                    ->setNumero($checkout['contact'])
                    ->setEtat(Payment::ETAT['VALIDE'])
                    ->setStatus(Payment::STATUS['CONFIRMER'])
                    ->setAgency($agency)
                    ->setTransaction($checkout['checkoutId'])
                    ->setTreasury($treasury);
                $this->em->persist($payment);

                if ($invoice->getType() === 'LOYER') {
                    $mtn = $checkout['amount'] - $invoice->getContract()->getCharge();
                    $payment
                        ->setLoyer($invoice->getPaye() === 0 ? $mtn : $checkout['amount'])
                        ->setCharge($invoice->getPaye() === 0 ? $invoice->getContract()->getCharge() : 0);
                }

                $totalP = $invoice->getPaye();
                if ($invoice->getMontant() === $invoice->getPaye()) {
                    $invoice->setEtat(Invoice::ETAT['SOLDE']);
                }

                if ($invoice->getPaye() > 0 && $invoice->getPaye() < $invoice->getMontant()) {
                    $invoice->setEtat(Invoice::ETAT['EN COURS']);
                }

                $this->em->persist($invoice);
                $this->em->persist($payment);

                // SMS
                $this->tenantSms->paiement($payment);
            }

            $transaction
                ->setReference($checkout['checkoutId'])
                ->setStatus(Transaction::STATUS['SUCCEEDED'])
            ;
        } 
        
        $this->em->persist($transaction);
        $this->em->flush();
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data)
    {
        if (!isset($data->invoicesUuids) || count($data->invoicesUuids) === 0) {
            throw new ExceptionApi(
                'La ou les facture(s) est/sont requise(s).',
                ['msg' => 'La ou les facture(s) est/sont requise(s).'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->invoicesUuids) && count($data->invoicesUuids) === 1) {
            if (!isset($data->amount)) {
                throw new ExceptionApi(
                    'Le montant à payer est requis.',
                    ['msg' => 'Le montant à payer est requis.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        if (!isset($data->operator)) {
            throw new ExceptionApi(
                'L\'opérateur est requis.',
                ['msg' => 'L\'opérateur est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->operator) && $data->operator !== BillingService::OPERATOR['DEBITCARD']) {
            if (!isset($data->mobile)) {
                throw new ExceptionApi(
                    'Le numéro de téléphone est requis pour les transactions mobile money.',
                    ['msg' => 'Le numéro de téléphone est requis pour les transactions mobile money.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            if (isset($data->operator) && $data->operator !== BillingService::OPERATOR['WAVE'] && $data->operator !== BillingService::OPERATOR['MTN'] && $data->operator !== BillingService::OPERATOR['MOOV']) {
                if (!isset($data->otp)) {
                    throw new ExceptionApi(
                        'Le code OTP est requis.',
                        ['msg' => 'Le code OTP est requis.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }
}
