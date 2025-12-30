<?php

namespace App\Mailing;

use App\Entity\Client\Rent;
use App\Entity\Client\Renew;
use App\Services\MailService;
use App\Entity\Client\Notice;
use App\Entity\Client\Payment;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Entity\Client\Penality;
use App\Entity\Client\Inventory;
use App\Entity\Client\RenewPayment;
use App\Entity\Client\Terminate;
use App\Manager\Client\NoticeManager;
use App\Repository\Client\InvoiceRepository;

class TenantMailing
{
    private $mailService;
    private $noticeManager;
    private $invoiceRepository;
    public function __construct(
        MailService $mailService,
        NoticeManager $noticeManager,
        InvoiceRepository $invoiceRepository
    ) {
        $this->mailService = $mailService;
        $this->noticeManager = $noticeManager;
        $this->invoiceRepository = $invoiceRepository;
    }

    /**
     * Création de contrat
     * @param Contract $contract
     * @return void
     */
    public function contract(Contract $contract)
    {
        //Script d'envoi de mail
        if ($contract->getTenant()->getUser()->getEmail()) {
            $invoice = $this->invoiceRepository->findOneBy([
                'contract' => $contract,
                'type' => Invoice::TYPE['ENTREE']
            ]);
            $this->mailService->email($contract->getTenant()->getUser()->getEmail(), [
                'contract' => $contract,
                'user' => $contract->getTenant()->getUser(),
                'invoice' => $invoice,
                'setting' => $contract->getAgency()->getSetting()
            ], $contract->getAgency()->getNom() . ' - Création de votre contrat', 3, 'mail/client/tenant/_contrat.html.twig', $contract->getAgency());
        }
    }

    /**
     * Renouvellement du contrat
     * @param Renew $renew
     * @return void
     */
    public function renew(Renew $renew)
    {
        //Script d'envoi de mail
        if ($renew->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($renew->getContract()->getTenant()->getUser()->getEmail(), [
                'renew' => $renew,
                'user' => $renew->getContract()->getTenant()->getUser(),
                'setting' => $renew->getAgency()->getSetting()
            ], $renew->getAgency()->getNom() . ' - Renouvellement de votre contrat', 3, 'mail/client/tenant/_renew.html.twig', $renew->getAgency());
        }
    }

    /**
     * Résiliation du contrat
     * @param Terminate $terminate
     * @return void
     */
    public function terminate(Terminate $terminate)
    {
        //Script d'envoi de mail
        if ($terminate->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($terminate->getContract()->getTenant()->getUser()->getEmail(), [
                'terminate' => $terminate,
                'user' => $terminate->getContract()->getTenant()->getUser(),
                'setting' => $terminate->getAgency()->getSetting()
            ], $terminate->getAgency()->getNom() . ' - Résiliation de votre contrat', 3, 'mail/client/tenant/_terminate.html.twig', $terminate->getAgency());
        }
    }

    /**
     * Etat des lieux
     * @param Inventory $inventory
     * @return void
     */
    public function inventory(Inventory $inventory)
    {
        //Script d'envoi de mail
        if ($inventory->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($inventory->getContract()->getTenant()->getUser()->getEmail(), [
                'inventory' => $inventory,
                'user' => $inventory->getContract()->getTenant()->getUser(),
                'setting' => $inventory->getAgency()->getSetting()
            ], $inventory->getAgency()->getNom() . ' - Etat des lieux', 3, 'mail/client/tenant/_inventory.html.twig', $inventory->getAgency());
        }
    }

    /**
     * Loyer
     * @param Rent $rent
     * @param Payment $payment
     * @return void
     */
    public function rent(Rent $rent, Payment $payment)
    {
        //Script d'envoi de mail
        if ($rent && $rent->getContract() && $rent->getContract()->getTenant() && $rent->getContract()->getTenant()->getUser() && $rent->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($rent->getContract()->getTenant()->getUser()->getEmail(), [
                'rent' => $rent,
                'invoice' => $rent->getInvoice(),
                'user' => $rent->getContract()->getTenant()->getUser(),
                'payment' => $payment,
                'setting' => $rent->getAgency()->getSetting()
            ], $rent->getAgency()->getNom() . ' - Quittance de Loyer', 3, 'mail/client/tenant/_rent.html.twig', $rent->getAgency());
        }
    }

    /**
     * Loyer
     * @param Rent $rent
     * @param RenewPayment $payment
     * @return void
     */
    public function rentRenew(Rent $rent, RenewPayment $payment)
    {
        //Script d'envoi de mail
        if ($rent && $rent->getContract() && $rent->getContract()->getTenant() && $rent->getContract()->getTenant()->getUser() && $rent->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($rent->getContract()->getTenant()->getUser()->getEmail(), [
                'rent' => $rent,
                'invoice' => $rent->getInvoice(),
                'user' => $rent->getContract()->getTenant()->getUser(),
                'payment' => $payment,
                'setting' => $rent->getAgency()->getSetting()
            ], $rent->getAgency()->getNom() . ' - Quittance de Loyer', 3, 'mail/client/tenant/_rent.html.twig', $rent->getAgency());
        }
    }

    /**
     * Pénalité
     * @param Penality $penality
     * @return void
     */
    public function penality(Penality $penality)
    {
        //Script d'envoi de mail
        if ($penality->getInvoice()->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($penality->getInvoice()->getContract()->getTenant()->getUser()->getEmail(), [
                'penality' => $penality,
                'user' => $penality->getInvoice()->getContract()->getTenant()->getUser(),
                'setting' => $penality->getAgency()->getSetting()
            ], $penality->getAgency()->getNom() . ' - Paiement de pénalité', 3, 'mail/client/tenant/_penality.html.twig', $penality->getAgency());
        }
    }

    /**
     * Paiement
     * @param Payment $payment
     * @return void
     */
    public function payment(Payment $payment)
    {
        $email = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract()->getTenant()->getEmail() : $payment->getInvoice()->getShort()->getTenant()->getEmail();
        $user = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract()->getTenant()->getUser() : $payment->getInvoice()->getShort()->getTenant()->getUser();
        //Script d'envoi de mail
        if ($email) {
            $this->mailService->email($email, [
                'payment' => $payment,
                'user' => $user,
                'setting' => $payment->getAgency()->getSetting()
            ], $payment->getAgency()->getNom() . ' - Reçu de paiement', 3, 'mail/client/tenant/_paiement.html.twig', $payment->getAgency());
        }
    }


     /**
     * Paiement
     * @param RenewPayment $payment
     * @return void
     */
    public function renewPayment(RenewPayment $payment)
    {
        $email = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract()->getTenant()->getEmail() : $payment->getInvoice()->getShort()->getTenant()->getEmail();
        $user = $payment->getInvoice()->getContract() ? $payment->getInvoice()->getContract()->getTenant()->getUser() : $payment->getInvoice()->getShort()->getTenant()->getUser();
        //Script d'envoi de mail
        if ($email) {
            $this->mailService->email($email, [
                'payment' => $payment,
                'user' => $user,
                'setting' => $payment->getAgency()->getSetting()
            ], $payment->getAgency()->getNom() . ' - Reçu de paiement', 3, 'mail/client/tenant/_paiement.html.twig', $payment->getAgency());
        }
    }

    /**
     * Avis d'écheance
     * @param Notice $notice
     * @return void
     */
    public function notice(Notice $notice)
    {
        //Script d'envoi de mail
        if ($notice->getContract()->getTenant()->getEmail()) {
            $invoiceNotices = $this->noticeManager->noticeData($notice);
            $this->mailService->email($notice->getContract()->getTenant()->getEmail(), [
                'notice' => $notice,
                'invoiceNotices' => $invoiceNotices,
                'user' => $notice->getContract()->getTenant()->getUser(),
                'setting' => $notice->getAgency()->getSetting()
            ], $notice->getAgency()->getNom() . ' - Avis d\'écheance', 3, 'mail/client/tenant/_notice.html.twig', $notice->getAgency());
        }
    }

    /**
     * 1 jour avant le délai de versement du loyer.
     * @param Rent $rent
     * @return void
     */
    public function oneDayBeforeRent(Rent $rent)
    {
        //Script d'envoi de mail
        if ($rent->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($rent->getContract()->getTenant()->getUser()->getEmail(), [
                'invoice' => $rent->getInvoice(),
                'user' => $rent->getContract()->getTenant()->getUser(),
                'setting' => $rent->getAgency()->getSetting()
            ], $rent->getAgency()->getNom() . ' - Paiement de Loyer dans J-1', 3, 'mail/client/tenant/_oneDayBeforeRent.html.twig', $rent->getAgency());
        }
    }

    /**
     * loyer passé à impayé.
     * @param Invoice $invoice
     * @return void
     */
    public function unPaidRent(Invoice $invoice)
    {
        //Script d'envoi de mail
        if ($invoice->getContract()->getTenant()->getUser()->getEmail()) {
            $this->mailService->email($invoice->getContract()->getTenant()->getUser()->getEmail(), [
                'invoice' => $invoice,
                'user' => $invoice->getContract()->getTenant()->getUser(),
                'setting' => $invoice->getAgency()->getSetting()
            ], $invoice->getAgency()->getNom() . ' - Loyer impayé ', 3, 'mail/client/tenant/_unPaidRent.html.twig', $invoice->getAgency());
        }
    }
}
