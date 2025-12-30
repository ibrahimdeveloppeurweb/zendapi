<?php

namespace App\Mailing;

use App\Services\MailService;
use App\Entity\Client\Mutate;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\FolderTerminate;
use App\Entity\Client\PaymentCustomer;

class CustomerMailing
{
    private $mailService;
    public function __construct(MailService $mailService)
    {
        $this->mailService = $mailService;
    }

    /**
     * Création du dossier
     * @param FolderCustomer $folder
     * @return void
     */
    public function folder(FolderCustomer $folder)
    {
        //Script d'envoi de mail
        if ($folder->getCustomer()->getUser()->getEmail()) {
            $this->mailService->email($folder->getCustomer()->getUser()->getEmail(), [
                'folderCustomer' => $folder,
                'setting' => $folder->getAgency()->getSetting()
            ], $folder->getAgency()->getNom() . ' - Création de votre dossier N°' . $folder->getCode(), 3, 'mail/client/customer/_folder.html.twig', $folder->getAgency());
        }
    }

    /**
     * Mutation du dossier
     * @param Mutate $mutate
     * @return void
     */
    public function mutate(Mutate $mutate)
    {
        //Script d'envoi de mail
        if ($mutate->getFolder()->getCustomer()->getUser()->getEmail()) {
            $this->mailService->email($mutate->getFolder()->getCustomer()->getUser()->getEmail(), [
                'mutate' => $mutate,
                'setting' => $mutate->getAgency()->getSetting()
            ], $mutate->getAgency()->getNom() . ' - Mutation de votre dossier', 3, 'mail/client/customer/_mutate.html.twig', $mutate->getAgency());
        }
    }

    /**
     * Résiliation du dossier
     * @param FolderTerminate $terminate
     * @return void
     */
    public function terminate(FolderTerminate $terminate)
    {
        //Script d'envoi de mail
        if ($terminate->getFolder()->getCustomer()->getUser()->getEmail()) {
            $this->mailService->email($terminate->getFolder()->getCustomer()->getUser()->getEmail(), [
                'terminate' => $terminate,
                'setting' => $terminate->getAgency()->getSetting()
            ], $terminate->getAgency()->getNom() . ' - Résiliation de votre dossier', 3, 'mail/client/customer/_terminate.html.twig', $terminate->getAgency());
        }
    }

    /**
     * Paiement
     * @param PaymentCustomer $payment
     * @return void
     */
    public function payment(PaymentCustomer $payment)
    {
        //Script d'envoi de mail
        if ($payment->getInvoice()->getFolder()->getCustomer()->getUser()->getEmail()) {
            $this->mailService->email($payment->getInvoice()->getFolder()->getCustomer()->getUser()->getEmail(), [
                'payment' => $payment,
                'setting' => $payment->getAgency()->getSetting()
            ], $payment->getAgency()->getNom() . ' - Paiement du ', 3, 'mail/client/customer/_paiement.html.twig', $payment->getAgency());
        }
    }
}
