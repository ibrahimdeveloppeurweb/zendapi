<?php

namespace App\Command\Test;

use App\Mailing\OwnerMailing;
use App\Mailing\AgencyMailing;
use App\Mailing\OthersMailing;
use App\Mailing\TenantMailing;
use App\Mailing\SecurityMailing;
use App\Mailing\CustomerMailing;
use App\Mailing\ProspectMailing;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RentRepository;
use App\Repository\Client\RenewRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\MutateRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\CustomerRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\InventoryRepository;
use Symfony\Component\Console\Command\Command;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\TerminateRepository;
use App\Repository\Admin\SubscriptionRepository;
use App\Repository\Client\RenewMandateRepository;
use App\Repository\Client\FolderCustomerRepository;
use Symfony\Component\Console\Input\InputInterface;
use App\Repository\Client\FolderTerminateRepository;
use App\Repository\Client\PaymentCustomerRepository;
use App\Repository\Client\RecommandationRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\TerminateMandateRepository;
use Symfony\Component\Console\Output\OutputInterface;

class CommandMailTest extends Command
{
        private $ownerMailing;
        private $tenantMailing;
        private $othersMailing;
        private $agencyMailing;
        private $customerMailing;
        private $prospectmailing;
        private $userRepository;
        private $rentRepository;
        private $securityMailing;
        private $renewRepository;
        private $agencyRepository;
        private $noticeRepository;
        private $mutateRepository;
        private $invoiceRepository;
        private $paymentRepository;
        private $mandateRepository;
        private $prospectRepository;
        private $contractRepository;
        private $penalityRepository;
        private $customerRepository;
        private $terminateRepository;
        private $inventoryRepository;
        private $repaymentRepository;
        private $renewMandateRepository;
        private $subscriptionRepository;
        private $recommandationRepository;
        private $folderCustomerRespository;
        private $folderTerminateRepository;
        private $paymentCustomerRepository;
        private $terminateMandateRepository;
        private $tenantRepository;
        protected static $defaultName = 'z:g:t:mails';
        /**
         * GenerateRentInvoice constructor.
         */
        public function __construct(
                OwnerMailing $ownerMailing,
                TenantMailing $tenantMailing,
                AgencyMailing $agencyMailing,
                OthersMailing $othersMailing,
                UserRepository $userRepository,
                RentRepository $rentRepository,
                ProspectMailing $prospectMailing,
                SecurityMailing $securityMailing,
                CustomerMailing $customerMailing,
                CustomerRepository $customerRepository,
                RenewRepository $renewRepository,
                AgencyRepository $agencyRepository,
                NoticeRepository $noticeRepository,
                MutateRepository $mutateRepository,
                InvoiceRepository $invoiceRepository,
                PaymentRepository $paymentRepository,
                MandateRepository $mandateRepository,
                ContractRepository $contractRepository,
                ProspectRepository $prospectRepository,
                PenalityRepository $penalityRepository,
                TerminateRepository $terminateRepository,
                RepaymentRepository $repaymentRepository,
                InventoryRepository $inventoryRepository,
                SubscriptionRepository $subscriptionRepository,
                RenewMandateRepository $renewMandateRepository,
                RecommandationRepository $recommandationRepository,
                FolderCustomerRepository $folderCustomerRespository,
                PaymentCustomerRepository $paymentCustomerRepository,
                FolderTerminateRepository $folderTerminateRepository,
                TerminateMandateRepository $terminateMandateRepository,
                TenantRepository $tenantRepository
        ) {
                parent::__construct();
                $this->ownerMailing = $ownerMailing;
                $this->tenantMailing = $tenantMailing;
                $this->agencyMailing = $agencyMailing;
                $this->othersMailing = $othersMailing;
                $this->userRepository = $userRepository;
                $this->rentRepository = $rentRepository;
                // $this->prospectMailing = $prospectMailing;     
                $this->customerMailing = $customerMailing;
                $this->customerRepository = $customerRepository;
                $this->securityMailing = $securityMailing;
                $this->renewRepository = $renewRepository;
                $this->mutateRepository = $mutateRepository;
                $this->agencyRepository = $agencyRepository;
                $this->noticeRepository = $noticeRepository;
                $this->invoiceRepository = $invoiceRepository;
                $this->paymentRepository = $paymentRepository;
                $this->mandateRepository = $mandateRepository;
                $this->contractRepository = $contractRepository;
                $this->penalityRepository = $penalityRepository;
                $this->prospectRepository = $prospectRepository;
                $this->terminateRepository = $terminateRepository;
                $this->inventoryRepository = $inventoryRepository;
                $this->repaymentRepository = $repaymentRepository;
                $this->subscriptionRepository = $subscriptionRepository;
                $this->renewMandateRepository = $renewMandateRepository;
                $this->recommandationRepository = $recommandationRepository;
                $this->folderCustomerRespository = $folderCustomerRespository;
                $this->folderTerminateRepository = $folderTerminateRepository;
                $this->paymentCustomerRepository = $paymentCustomerRepository;
                $this->terminateMandateRepository = $terminateMandateRepository;
                $this->tenantRepository = $tenantRepository;
        }

        protected function configure(): void
        {
                // ...
        }

        protected function execute(InputInterface $input, OutputInterface $output): int
        {
                // AGENCY MAILS
                // $output->writeln("Envoi des mails de agence en cours");
                // $agency = $this->agencyRepository->findOneById(9);
                // $this->agencyMailing->create($agency);


                // SECURITY MAILS
                // $output->writeln("Envoi des mails de securité en cours");
                // $user1 = $this->userRepository->findOneById(1);
                // $user2 = $this->userRepository->findOneById(3);
                // $agency = $this->agencyRepository->findOneById(4);
                // $this->securityMailing->changeIp($user1);
                // $this->securityMailing->firstConnexion($user1);
                // $this->securityMailing->enabled($user2, '7wp0wXUL');
                // $this->securityMailing->disabled($user2, '7wp0wXUL');
                // $this->securityMailing->resetPassword($user2, '7wp0wXUL');
                // $this->securityMailing->forgotPassword($user2, '7wp0wXUL');
                // $this->securityMailing->userCreate($user2, '7wp0wXUL', $agency);

                // TENANT MAILS
                // $output->writeln("Envoi des mails du locataire en cours");
                // $rent = $this->rentRepository->findOneById(7);
                // $renew = $this->renewRepository->findOneById(1);
                // $notice = $this->noticeRepository->findOneById(4);
                // $payment = $this->paymentRepository->findOneById(4);
                // $invoice = $this->invoiceRepository->findOneById(1);
                // $penality = $this->penalityRepository->findOneById(1);
                // $contract = $this->contractRepository->findOneById(2);
                // $terminate = $this->terminateRepository->findOneById(5);
                // $inventory = $this->inventoryRepository->findOneById(1);
                // $this->tenantMailing->rent($rent, $payment);
                // $this->tenantMailing->notice($notice);
                // $this->tenantMailing->renew($renew);
                // $this->tenantMailing->payment($payment);
                // $this->tenantMailing->penality($penality);
                // $this->tenantMailing->contract($contract);
                // // $this->tenantMailing->unPaidRent($invoice);
                // $this->tenantMailing->terminate($terminate);
                // $this->tenantMailing->inventory($inventory);
                // $this->tenantMailing->oneDayBeforeRent($rent);

                // OWNER MAILS
                // $output->writeln("Envoi des mails du propriétaire en cours");
                // $mandate = $this->mandateRepository->findOneById(1);
                // $renewMandate = $this->renewMandateRepository->findOneById(1);
                // $terminateMandate = $this->terminateMandateRepository->findOneById(1);
                // $repayment = $this->repaymentRepository->findOneById(1);
                // $this->ownerMailing->mandate($mandate);
                // $this->ownerMailing->renewMandate($renewMandate);
                // $this->ownerMailing->terminate($terminateMandate);
                // $this->ownerMailing->repayment($repayment);


                // AGENCY MAILS
                // $output->writeln("Envoi des mails de l'agence en cours");
                // $agency = $this->agencyRepository->findOneById(2);
                // $subscription = $this->subscriptionRepository->findOneById(2);
                // $this->agencyMailing->akwaba($agency);
                // $this->agencyMailing->create($agency);
                // $this->agencyMailing->beginnigOfCreate($agency);
                // $this->agencyMailing->flashinfo($agency);
                // $this->agencyMailing->subscriExpiration($agency, $subscription);
                // $this->agencyMailing->oneWeekBeforeSubscript($agency, $subscription);
                // $this->agencyMailing->afterRenewSubscript($agency, $subscription);
                // $this->agencyMailing->paymentSubscriptInvoice($agency, $subscription);


                // CUSTOMER MAILS
                // $output->writeln("Envoi des mails du client en cours");
                // $folder = $this->folderCustomerRespository->findOneById(2);
                // $mutate = $this->mutateRepository->findOneById(1);
                // $terminate = $this->folderTerminateRepository->findOneById(1);
                // $payment = $this->paymentCustomerRepository->findOneById(3);
                // $this->customerMailing->folder($folder);
                // $this->customerMailing->mutate($mutate);
                // $this->customerMailing->terminate($terminate);
                // $this->customerMailing->payment($payment);

                // RECOMMANDATION MAILS
                // $output->writeln("Envoi de mails de récommandation en cours");
                // $recommandation = $this->recommandationRepository->findOneById(2);
                // $this->othersMailing->recommendation($recommandation);


                // PROSPECT MAILS 

                // $output->writeln("Envoi de mails de prospect en cours");
                // $prospect = $this->prospectRepository->findOneById(1);
                // dd($prospect);
                // $user = $this->userRepository->findOneById(4);

                // MAILS ASSIGNATIONS 
                // $this->prospectMailing->NotifAssigmentSendToCommercial($prospect);
                // $this->prospectMailing->NotifAssigmentSendToUser($user);
                // $this->prospectmailing->NotifAssigmentSendToSubscriber($prospect);

                // MAILS D'ABONNEMENTS
                // $this->prospectmailing->NotifsuscribersSendTosubscriber($prospect);
                // $this->prospectMailing->NotifsuscribersSendToUser($user);

                // MAILS D'ACTIVITES DU PROSPECT
                // $this->prospectmailing->NotifActivitiesSendToSubscriber($prospect);
                // $this->prospectMailing->NotifActivitiesSendToUser($user);

                // MAILS DE MIGRATION D'ETAPE DU PROSPECT
                // $this->prospectmailing->NotifMigrationSendToSuscribers($prospect);
                // $this->prospectMailing->NotifMigrationSendToUser($user);

                // MAILS DE CONVERSION DU PROSPECT EN CLIENT
                // $this->prospectmailing->NotifConversionSendToSuscribers($prospect);
                // $this->prospectMailing->NotifConversionSendToUser($user);
                // $this->prospectMailing->NotifMigrationSendToUser($user);

                $tenant = $this->tenantRepository->find(6411);
                dd($tenant->getImpaye());

                $output->writeln("L'envoi des mails s'est déroulée avec succès");
                return Command::SUCCESS;
        }
}
