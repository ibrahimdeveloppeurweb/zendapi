<?php

namespace App\Billing;

use App\Utils\Fonctions;
use App\Entity\Admin\Bill;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Services\BillingService;
use App\Entity\Admin\PaymentBill;
use App\Entity\Billing\Transaction;
use App\Repository\Admin\BillRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Billing\TransactionRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AgencyBilling 
{
    private $em;
    /** @var User */
    private $user;
    private $fonctions;
    private $billRepository;
    private $billingService;
    private $transactionRepository;
    public function __construct(
        Fonctions $fonctions,
        EntityManagerInterface $em,
        BillingService $billingService,
        BillRepository $billRepository,
        TokenStorageInterface $tokenStorageInterface,
        TransactionRepository $transactionRepository
    )
    {
        $this->em = $em;
        $this->fonctions = $fonctions;
        $this->billingService = $billingService;
        $this->billRepository = $billRepository;
        $this->transactionRepository = $transactionRepository;
        if ($tokenStorageInterface->getToken()) {
            $this->user = $tokenStorageInterface->getToken()->getUser();
        }
    }

    /**
     * Ajout d'une transaction
     * @param object $data
     * @param Bill $bill
     * @throws ExceptionApi
     * @return void
     */
    public function transaction(object $data, Bill $bill) 
    {
        $this->checkRequirements($data);
        //Calcul des frais en fontion de l'operateur
        $fees = $this->fonctions->fee($data->operator, $data->amount);
        $transaction = new Transaction();
        $transaction
            ->setAmount($data->amount)
            ->setOperator($data->operator)
            ->setFees($fees)
            ->setBill($bill)
            ->setAgency($bill->getAgency())
            ->setConcern(Transaction::CONCERN['AGENCY'])
            ->setType(Transaction::TYPE['PAYMENT_BILL'])
        ;
        $this->em->persist($transaction);
        $this->em->flush();
        $datas = [
            'amount' => ($data->amount + $fees),
            'mobile' => $data->mobile,
            'operator' => $data->operator,
            'platform' => 'ZENAPI',
            'successUrl' => $data->successUrl,
            'errorUrl' => $data->errorUrl,
            'reference' => json_decode(json_encode([
                'transactionUuid' => $transaction->getUuid(),
                'billUuid' => $bill->getUuid()
            ])),
            'otp' => $data->otp,
            'channel' => 'tpe',
            'countryCode' => isset($data->countryCode) ? $data->countryCode : "CI"
        ];
        
        $checkout = $this->billingService->checkout(json_decode(json_encode($datas)));
        
        $transaction->setReference($checkout['checkoutId']);
        $this->em->persist($transaction);
        $this->em->flush();

        $checkout['clientReference'] = json_decode(stripslashes($checkout['clientReference']));
        return $checkout;
    }

    public function payment($checkout) 
    {
        $reference = json_decode($checkout['clientReference']);
        $transaction = $this->transactionRepository->findOneByUuid($reference->transactionUuid);
        /** @var Bill $bill */
        $bill = $this->billRepository->findOneByUuid($reference->billUuid);

        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['FAILED'])) {
            $transaction
                ->setReference($checkout['checkoutId'])
                ->setStatus(Transaction::STATUS['FAILED'])
            ;
        }  

        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['SUCCEEDED'])) {
            $mode = $checkout['operator'] === "DEBITCARD" ? PaymentBill::MODE['CARTE'] : PaymentBill::MODE[strtoupper($checkout['operator'])];

            $paymentBill = new PaymentBill();
            $paymentBill
                ->setBill($bill)
                ->setMode($mode)
                ->setCree(PaymentBill::CREE['EN LIGNE'])
                ->setEffectue(PaymentBill::EFFECTUE['LUI MEME'])
                ->setCompte(PaymentBill::COMPTE['CREDIT'])
                ->setMontant($checkout['amount'])
                ->setDate(new \DateTime($checkout['transactionDate']))
                ->setTiers($this->user ? $this->user->getNom() : null)
                ->setSource(strtoupper($checkout['operator']))
                ->setNumero($checkout['contact'])
                ->setEtat(PaymentBill::ETAT['VALIDE'])
                ->setStatus(PaymentBill::STATUS['CONFIRMER'])
            ;
            $this->em->persist($paymentBill);

            $bill->setEtat(Bill::ETAT['SOLDE']);
            $this->em->persist($bill);

            //On active l'agence
            $agency = $bill->getAgency();
            $agency->setEtat(Agency::ETAT['ACTIF']);
            $this->em->persist($agency);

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
        if (!isset($data->amount)) {
            throw new ExceptionApi('Le montant à payer est requis.',
                ['msg' => 'Le montant à payer est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (isset($data->amount) && $data->amount <= 0) {
            throw new ExceptionApi('Le montant à payer ne peut être inférieur ou égal à 0.',
                ['msg' => 'Le montant à payer ne peut être inférieur ou égal à 0.'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->operator)) {
            throw new ExceptionApi('L\'opérateur est requis.',
                ['msg' => 'L\'opérateur est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (isset($data->operator) && $data->operator !== Transaction::OPERATOR['DEBITCARD']) {
            if (!isset($data->mobile)) {
                throw new ExceptionApi('Le numéro de téléphone est requis pour les transactions mobile money.',
                    ['msg' => 'Le numéro de téléphone est requis pour les transactions mobile money.'], Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            if (isset($data->operator) && $data->operator !== Transaction::OPERATOR['WAVE'] && 
                $data->operator !== Transaction::OPERATOR['MTN'] && 
                $data->operator !== BillingService::OPERATOR['MOOV'] &&
                $data->operator !== BillingService::OPERATOR['DEBITCARD']) {
                if (!isset($data->otp)) {
                    throw new ExceptionApi('Le code OTP est requis.',
                        ['msg' => 'Le code OTP est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
        if (!isset($data->successUrl)) {
            throw new ExceptionApi('L\'URL de rédirection en cas de succès est requis.',
                ['msg' => 'L\'URL de rédirection en cas de succès est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->errorUrl)) {
            throw new ExceptionApi('L\'URL de rédirection en cas d\'échec est requis.',
                ['msg' => 'L\'URL de rédirection en cas d\'échec est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}