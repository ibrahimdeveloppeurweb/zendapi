<?php 

namespace App\Billing;

use App\Utils\Fonctions;
use App\Entity\Admin\Agency;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Services\BillingService;
use App\Entity\Billing\Transaction;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\AdvanceFolder;
use App\Entity\Client\EcheanceFolder;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\PaymentCustomer;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Billing\TransactionRepository;
use App\Repository\Client\AdvanceFolderRepository;
use App\Repository\Client\InvoiceFolderRepository;
use App\Repository\Client\EcheanceFolderRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CustomerBilling
{
    private $em;
    /** @var User */
    private $user;
    private $fonctions;
    private $adminSetting;
    private $billingService;
    private $invoiceFolderRepository;
    private $settingRepository;
    private $transactionRepository;
    private $treasuryRepository;
    private $echeanceRepository;
    private $advanceRepository;
    public function __construct(
        Fonctions $fonctions,
        EntityManagerInterface $em,
        BillingService $billingService,
        InvoiceFolderRepository $invoiceFolderRepository,
        SettingRepository $settingRepository,
        TransactionRepository $transactionRepository,
        TokenStorageInterface $tokenStorageInterface,
        TreasuryRepository $treasuryRepository,
        EcheanceFolderRepository $echeanceRepository,
        AdvanceFolderRepository $advanceRepository
    )
    {
        $this->fonctions = $fonctions;
        $this->billingService = $billingService;
        $this->invoiceFolderRepository = $invoiceFolderRepository;
        $this->em = $em;
        $this->settingRepository = $settingRepository;
        $this->adminSetting = $this->settingRepository->findOneByAgency(null);
        $this->transactionRepository = $transactionRepository;
        if ($tokenStorageInterface->getToken()) {
            $this->user = $tokenStorageInterface->getToken()->getUser();
        }
        $this->treasuryRepository = $treasuryRepository;
        $this->echeanceRepository = $echeanceRepository;
        $this->advanceRepository = $advanceRepository;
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
            $invoice = $this->invoiceFolderRepository->findOneByUuid($uuid);
            $invoices[] = $invoice;

            if (!$invoice) {
                throw new ExceptionApi(
                    'Facture introuvable, impossible de continuer la transaction.',
                    ['msg' => 'Facture introuvable, impossible de continuer la transaction.']
                );
            }

            if ($invoice->getEtat() === InvoiceFolder::ETAT['SOLDE']) {
                throw new ExceptionApi(
                    'La facture '. $invoice->getLibelle() .' a déjà été soldée, impossible de continuer la transaction.',
                    ['msg' => 'La facture '. $invoice->getLibelle() .' a déjà été soldée, impossible de continuer la transaction.']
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
            ->setConcern(Transaction::CONCERN['CLIENT'])
            ->setType(Transaction::TYPE['PAYMENT_CUSTOMER'])
        ;

        foreach ($invoices as $invoice) {
            $transaction->addInvoiceFolder($invoice);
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
                'invoicesUuids' => $data->invoicesUuids,
                'echeancesUuids' => isset($data->echeancesUuids) ? $data->echeancesUuids : null,
                'avancementsUuids' => isset($data->avancementsUuids) ? $data->avancementsUuids : null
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
            $invoices[] = $this->invoiceFolderRepository->findOneByUuid($uuid);
        }

        /** @var Agency $agency */
        $agency = $invoices[0]->getAgency();
        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['FAILED'])) {
            $transaction
                ->setReference($checkout['checkoutId'])
                ->setStatus(Transaction::STATUS['FAILED'])
            ;
        }  

        if ($checkout['paymentStatus'] === strtoupper(Transaction::STATUS['SUCCEEDED'])) {
            $mode = $checkout['operator'] === "debitcard" ? Payment::MODE['CARTE'] : Payment::MODE[strtoupper($checkout['operator'])];
            foreach ($invoices as $invoice) {
                $folder = $invoice->getFolder();
                $treasury = $this->treasuryRepository->findOneByAgency($agency);
                $payment = new PaymentCustomer();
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
                    ->setFolderUuid($folder->getUuid())
                    ->setTreasury($treasury)
                ;
                $this->em->persist($payment);
                
                if ($folder->getModalite() === FolderCustomer::MODALITE['ECHEANCE']) {
                    if ($reference->echeancesUuids) {
                        foreach ($reference->echeancesUuids as $uuid) {
                            /** @var EcheanceFolder $echeance */
                            $echeance = $this->echeanceRepository->findOneByUuid($uuid);
                            $echeance->setEtat(EcheanceFolder::ETAT['PAYE']);
                            $this->em->persist($echeance);
                        }
                    }
                }
                
                if ($folder->getModalite() === FolderCustomer::MODALITE['AVANCEMENT']) {
                    if ($reference->avancementsUuids) {
                        foreach ($reference->avancementsUuids as $uuid) {
                            /** @var AdvanceFolder $advance */
                            $advance = $this->advanceRepository->findOneByUuid($uuid);
                            $advance->setEtat(AdvanceFolder::ETAT['PAYE']);
                            $this->em->persist($advance);
                        }
                    }
                }

            
                if ($invoice->getMontant() === $invoice->getPaye()) {
                    $invoice->setEtat(InvoiceFolder::ETAT['SOLDE']);
                }

                if ($invoice->getPaye() > 0 && $invoice->getPaye() < $invoice->getMontant()) {
                    $invoice->setEtat(InvoiceFolder::ETAT['EN COURS']);
                }

                $this->em->persist($invoice);
                $this->em->persist($payment);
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
            throw new ExceptionApi('La ou les facture(s) est/sont requise(s).',
                ['msg' => 'La ou les facture(s) est/sont requise(s).'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->invoicesUuids) && count($data->invoicesUuids) === 1) {
            if (!isset($data->amount)) {
                throw new ExceptionApi('Le montant à payer est requis.',
                    ['msg' => 'Le montant à payer est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        if (!isset($data->operator)) {
            throw new ExceptionApi('L\'opérateur est requis.',
                ['msg' => 'L\'opérateur est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (isset($data->operator) && $data->operator !== BillingService::OPERATOR['DEBITCARD']) {
            if (!isset($data->mobile)) {
                throw new ExceptionApi('Le numéro de téléphone est requis pour les transactions mobile money.',
                    ['msg' => 'Le numéro de téléphone est requis pour les transactions mobile money.'], Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            if (isset($data->operator) && $data->operator !== BillingService::OPERATOR['WAVE'] && $data->operator !== BillingService::OPERATOR['MTN'] && $data->operator !== BillingService::OPERATOR['MOOV']) {
                if (!isset($data->otp)) {
                    throw new ExceptionApi('Le code OTP est requis.',
                        ['msg' => 'Le code OTP est requis.'], Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }
}

