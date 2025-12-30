<?php

namespace App\Billing;

use App\Sms\ReservationSms;
use App\Utils\Fonctions;
use App\Entity\Admin\Agency;
use App\Entity\Client\Invoice;
use App\Entity\Client\Reservation;
use App\Entity\Client\PaymentPreservation;
use App\Exception\ExceptionApi;
use App\Services\BillingService;
use App\Entity\Billing\Transaction;
use App\Entity\Client\InvoicePreservation;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\InvoicePreservationRepository;
use App\Repository\Client\ReservationRepository;

use Symfony\Component\HttpFoundation\Response;
use App\Repository\Billing\TransactionRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PreservationBilling
{
    private $em;
    /** @var User */
    private $user;
    private $reservationSms;
    private $fonctions;
    private $adminSetting;
    private $billingService;
    private $invoicePreservationRepository;
    private $settingRepository;
    private $reservationRepository;
    private $transactionRepository;
    private $treasuryRepository;
    public function __construct(
        Fonctions $fonctions,
        ReservationSms $reservationSms,
        EntityManagerInterface $em,
        BillingService $billingService,
        InvoicePreservationRepository $invoicePreservationRepository,
        SettingRepository $settingRepository,
        TransactionRepository $transactionRepository,
        TokenStorageInterface $tokenStorageInterface,
        TreasuryRepository $treasuryRepository,
        ReservationRepository $reservationRepository
    ) {
        $this->fonctions = $fonctions;
        $this->billingService = $billingService;
        $this->invoicePreservationRepository = $invoicePreservationRepository;
        $this->em = $em;
        $this->settingRepository = $settingRepository;
        $this->adminSetting = $this->settingRepository->findOneByAgency(null);
        $this->transactionRepository = $transactionRepository;
        if ($tokenStorageInterface->getToken()) {
            $this->user = $tokenStorageInterface->getToken()->getUser();
        }
        $this->reservationSms = $reservationSms;
        $this->treasuryRepository = $treasuryRepository;
        $this->reservationRepository = $reservationRepository;
        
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
        $amount = $data->montant ? $data->montant : 0;
        $reservation = $this->reservationRepository->findOneByUuid($data->reservation);
      
        if (!$reservation) {
            throw new ExceptionApi(
                'Reservation introuvable, impossible de continuer la transaction.',
                ['msg' => 'Reservation introuvable, impossible de continuer la transaction.']
            );
        }
        $invoice = $this->invoicePreservationRepository->findOneByReservation($reservation);
        
        if (!$invoice) {
            throw new ExceptionApi(
                'Facture introuvable, impossible de continuer la transaction.',
                ['msg' => 'Facture introuvable, impossible de continuer la transaction.']
            );
        }
        if ($invoice->getEtat() === InvoicePreservation::ETAT['SOLDE']) {
            throw new ExceptionApi(
                'La facture ' . $invoice->getLibelle() . ' a déjà été soldée, impossible de continuer la transaction.',
                ['msg' => 'La facture ' . $invoice->getLibelle() . ' a déjà été soldée, impossible de continuer la transaction.']
            );
        }

        //Calcul des frais en fontion de l'operateur
        $fees = $this->fonctions->fee($data->operator, $data->montant);
      
        $operateur =  $data->operator;
        $data = [
            'amount' => ($amount + $fees),
            'mobile' => $data->numero,
            'operator' => $data->operator,
            'platform' => 'ZENAPI',
            'reference' => $invoice->getUuid(),
            'otp' => isset($data->code) ? $data->code : null,
            'channel' => 'tpe',
            'successUrl' => isset($data->successUrl) ? $data->successUrl : null,
            'errorUrl' => isset($data->errorUrl) ? $data->errorUrl : null,
            'countryCode' => isset($data->countryCode) ? $data->countryCode : "BJ",
            'callbackUrl' => isset($data->callbackUrl) ? $data->callbackUrl : null
        ];

        $checkout = null;        
        try {
            $checkout = $this->billingService->checkout(json_decode(json_encode($data)));        
        } catch (ExceptionApi $th) {
            throw new ExceptionApi("Une erreur c'est produite lors du paiement.");
        }

        if ($checkout) { 
            /** @var Agency $agency */
            $agency = $invoice->getAgency();
            $transaction = new Transaction();
            $transaction
                ->setAgency($agency)
                ->setAmount($amount)
                ->setFees($fees)
                ->setRepayment($amount)
                ->setOperator(Transaction::OPERATOR[$operateur])
                ->setConcern(Transaction::CONCERN['PRESERVATION_SIMAU'])
                ->setType(Transaction::TYPE['PAYMENT'])
                ->setStatus($checkout['paymentStatus'])
                ->setReference($checkout['checkoutId'])
                ->setInvoicePreservation($invoice);

            $this->em->persist($transaction);
            $this->em->flush();

            $clientReference = json_decode(stripslashes($checkout['clientReference']));
            $checkout['clientReference'] = json_encode($clientReference);

            $this->payment($checkout,$invoice);
        
        }

        return $checkout;
    }

    /**
     * Ajouter un paiement
     * @param array $checkout
     * @return void
     */
    public function payment(array $checkout, $invoice)
    {
        $transaction = $this->transactionRepository->findOneBy(["reference" => $checkout['checkoutId']]);
        
        /** @var Agency $agency */
        $agency = $invoice->getAgency();
        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['FAILED'])) {
            $transaction
                ->setReference($checkout['checkoutId'])
                ->setStatus(Transaction::STATUS['FAILED']);
        }

        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['SUCCEEDED'])) {
            $mode = $checkout['operator'] === "debitcard" ? PaymentPreservation::MODE['CARTE'] : PaymentPreservation::MODE['MOBILE MONEY'];
            $payment = new PaymentPreservation();
            $payment
                ->setInvoicePreservation($invoice)
                ->setMode($mode)
                ->setCree(PaymentPreservation::CREE['WEB'])
                ->setMontant($checkout['amount'])
                ->setDate(new \DateTime($checkout['transactionDate']))
                ->setTiers($this->user ? $this->user->getNom() : null)
                ->setSource(strtoupper($checkout['operator']))
                ->setNumero($checkout['contact'])
                ->setEtat(PaymentPreservation::ETAT['VALIDE'])
                ->setStatus(PaymentPreservation::STATUS['CONFIRMER'])
                ->setAgency($agency)
                ->setTransaction($checkout['checkoutId'])    
                ->setStatus(Transaction::STATUS['SUCCEEDED']);
            $this->em->persist($payment);

        
            $totalP = $invoice->getPaye();
            if ($invoice->getMontant() === $invoice->getPaye()) {
                $invoice->setEtat(InvoicePreservation::ETAT['SOLDE']);
                
                // on indique que tous les offres on eté payer
                if($invoice->getReservation()) {
                    $invoice->getReservation()->setPaye(Reservation::PAYE['OUI']);
                    $invoice->getReservation()->setStatus(Reservation::STATUS['TERMINE']);      
                }
            }

            if ($invoice->getPaye() > 0 && $invoice->getPaye() < $invoice->getMontant()) {
                $invoice->setEtat(InvoicePreservation::ETAT['EN COURS']);
            }

            $this->em->persist($invoice);
            $this->em->persist($payment);

            // SMS
            // $this->reservationSms->paiement($payment);
        } 
        
        $this->em->persist($transaction);
        $this->em->flush();
    }

    public function retrieveCheckout($checkout, $invoice)
    {                
        $invoice = $this->invoicePreservationRepository->findOneByUuid($checkout['invoice']);           
        $this->payment($checkout,$invoice);
        return $checkout;
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data)
    {        
            if (!isset($data->montant)) {
                throw new ExceptionApi(
                    'Le montant à payer est requis.',
                    ['msg' => 'Le montant à payer est requis.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

        if (!isset($data->operator)) {
            throw new ExceptionApi(
                'L\'opérateur est requis.',
                ['msg' => 'L\'opérateur est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->numero) && $data->operator !== BillingService::OPERATOR['DEBITCARD']) {
            if (!isset($data->numero)) {
                throw new ExceptionApi(
                    'Le numéro de téléphone est requis pour les transactions mobile money.',
                    ['msg' => 'Le numéro de téléphone est requis pour les transactions mobile money.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            if (isset($data->operator) && $data->operator !== BillingService::OPERATOR['WAVE'] && $data->operator !== BillingService::OPERATOR['MTN'] && $data->operator !== BillingService::OPERATOR['MOOV']) {
                if (!isset($data->code)) {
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
