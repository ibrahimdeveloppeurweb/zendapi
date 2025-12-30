<?php

namespace App\Command\Test;

use App\Configs\SMSConfig;
use App\Sms\OwnerSms;
use App\Sms\AgencySms;
use App\Sms\TenantSms;
use App\Sms\SecuritySms;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RentRepository;
use App\Repository\Client\RenewRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\InventoryRepository;
use Symfony\Component\Console\Command\Command;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\TerminateRepository;
use App\Repository\Admin\SubscriptionRepository;
use App\Repository\Client\RenewMandateRepository;
use Symfony\Component\Console\Input\InputInterface;
use App\Repository\Client\TerminateMandateRepository;
use App\Utils\Fonctions;
use Symfony\Component\Console\Output\OutputInterface;

class CommandSMSTest extends Command
{
    private $ownerSms;
    private $tenantSms;
    private $agencySms;
    private $userRepository;
    private $rentRepository;
    private $securitySms;
    private $renewRepository;
    private $agencyRepository;
    private $noticeRepository;
    private $invoiceRepository;
    private $paymentRepository;
    private $mandateRepository;
    private $contractRepository;
    private $penalityRepository;
    private $terminateRepository;
    private $inventoryRepository;
    private $repaymentRepository;
    private $renewMandateRepository;
    private $subscriptionRepository;
    private $terminateMandateRepository;
    private $SMSConfig;
    private $functions;
    protected static $defaultName = 'z:g:t:sms';
    /**
     * GenerateRentInvoice constructor.
     */
    public function __construct(
        OwnerSms $ownerSms,
        TenantSms $tenantSms,
        AgencySms $agencySms,
        UserRepository $userRepository,
        RentRepository $rentRepository,
        SecuritySms $securitySms,
        RenewRepository $renewRepository,
        AgencyRepository $agencyRepository,
        NoticeRepository $noticeRepository,
        InvoiceRepository $invoiceRepository,
        PaymentRepository $paymentRepository,
        MandateRepository $mandateRepository,
        ContractRepository $contractRepository,
        PenalityRepository $penalityRepository,
        TerminateRepository $terminateRepository,
        RepaymentRepository $repaymentRepository,
        InventoryRepository $inventoryRepository,
        RenewMandateRepository $renewMandateRepository,
        SubscriptionRepository $subscriptionRepository,
        TerminateMandateRepository $terminateMandateRepository,
        SMSConfig $SMSConfig,
        Fonctions $functions
    ) {
        parent::__construct();
        $this->ownerSms = $ownerSms;
        $this->tenantSms = $tenantSms;
        $this->agencySms = $agencySms;
        $this->userRepository = $userRepository;
        $this->rentRepository = $rentRepository;
        $this->securitySms = $securitySms;
        $this->renewRepository = $renewRepository;
        $this->agencyRepository = $agencyRepository;
        $this->noticeRepository = $noticeRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->paymentRepository = $paymentRepository;
        $this->mandateRepository = $mandateRepository;
        $this->contractRepository = $contractRepository;
        $this->penalityRepository = $penalityRepository;
        $this->terminateRepository = $terminateRepository;
        $this->inventoryRepository = $inventoryRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->renewMandateRepository = $renewMandateRepository;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->terminateMandateRepository = $terminateMandateRepository;
        $this->SMSConfig = $SMSConfig;
        $this->functions = $functions;
    }

    protected function configure(): void
    {
        // ...
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // TEST SENDER ID AGENCE
        // $output->writeln("Envoi des SMS de securité en cours");
        // $agency = $this->agencyRepository->findOneById(102);
        // $check = !$agency ? true : $this->functions->checkSmsCompte($agency);
        // dd($check);
        // $this->agencySms->senderTest($agency);

        // SECURITY SMS
        // $output->writeln("Envoi des SMS de securité en cours");
        // $user1 = $this->userRepository->findOneById(1);
        // $user2 = $this->userRepository->findOneById(3);
        // $this->securitySms->create($user2, '7wp0wXUL', $agency);
        // $this->securitySms->firstConnexion($user1);
        // $this->securitySms->changeIp($user1);
        // $this->securitySms->forgotPassword($user2, '7wp0wXUL');
        // $this->securitySms->resetPassword($user2, '7wp0wXUL');
        // $this->securitySms->disabled($user2, '7wp0wXUL');
        // $this->securitySms->enabled($user2, '7wp0wXUL');

        // TENANT SMS
        // $output->writeln("Envoi des SMS du locataire en cours");
        // $contract = $this->contractRepository->findOneById(2);
        // $renew = $this->renewRepository->findOneById(1);
        // $terminate = $this->terminateRepository->findOneById(1);
        // $inventory = $this->inventoryRepository->findOneById(1);
        // $rent = $this->rentRepository->findOneById(11);
        // $invoice = $this->invoiceRepository->findOneById(10);
        // $penality = $this->penalityRepository->findOneById(1);
        // $payment = $this->paymentRepository->findOneById(42);
        // $notice = $this->noticeRepository->findOneById(1);
        // $this->tenantSms->contrat($contract);
        // $this->tenantSms->renew($renew);
        // $this->tenantSms->terminate($terminate);
        // $this->tenantSms->inventory($inventory);
        // $this->tenantSms->rent($rent);
        // $this->tenantSms->penality($penality);
        // $this->tenantSms->paiement($payment);
        // $this->tenantSms->notice($notice);
        // $this->tenantSms->oneDayBeForRent($rent);
        // $this->tenantSms->unPaidRent($invoice);

        // OWNER SMS
        // $output->writeln("Envoi des SMS du propriétaire en cours");
        // $mandate = $this->mandateRepository->findOneById(1);
        // $renewMandate = $this->renewMandateRepository->findOneById(1);
        // $terminateMandate = $this->terminateMandateRepository->findOneById(1);
        // $repayment = $this->repaymentRepository->findOneById(1);
        // $this->ownerSms->mandate($mandate);
        // $this->ownerSms->renewMandate($renewMandate);
        // $this->ownerSms->terminate($terminateMandate);
        // $this->ownerSms->repayment($repayment);


        // AGENCY SMS
        // $output->writeln("Envoi des SMS de l'agence en cours");
        // $agency = $this->agencyRepository->findOneById(2);
        // $subscription = $this->subscriptionRepository->findOneById(2);
        // $this->agencySms->akwaba($agency);
        // $this->agencySms->subscriExpiration($agency, $subscription);
        // $this->agencySms->oneWeekBeforeSubscript($agency, $subscription);
        // $this->agencySms->afterRenewSubscript($agency, $subscription);
        // $this->agencySms->paymentSubscriptInvoice($agency, $subscription);

        $agencies = $this->agencyRepository->findAll();
        foreach ($agencies as $agency) {
            $sender = Fonctions::sender($agency);
            $resp = $this->SMSConfig->send("+2250709296809", "Ceci est un test d\'envoi de SMS avec le SENDER {$sender}"  , $sender, null);
            if ($resp) {
                $output->writeln("Succès de l'envoi de SMS avec le SENDER {$sender}");
            } else {
                $output->writeln("Échec de l'envoi de SMS avec le SENDER {$sender}");
            }
        }


        // $resp = $this->SMSConfig->send("+2250709296809", 'Ceci est un test d\'envoi de SMS', Fonctions::sender($agency), null);
        /*$resp = $this->SMSConfig->send("+2250709296809", 'Ceci est un test d\'envoi de SMS', 'ZenAPI CI', null);
        if ($resp) {
            $output->writeln("L'envoi des SMS s'est déroulée avec succès");
        } else {

            $output->writeln("L'envoi des SMS ne s'est  pas déroulée avec succès");
        }
        dump($resp);*/

        return Command::SUCCESS;
    }
}
