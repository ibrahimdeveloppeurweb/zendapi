<?php

namespace App\Mailing;

use App\Services\MailService;
use App\Entity\Client\Mandate;
use App\Entity\Client\Repayment;
use App\Entity\Client\RenewMandate;
use App\Entity\Client\TerminateMandate;

class OwnerMailing
{
    private $mailService;
    public function __construct(MailService $mailService)
    {
        $this->mailService = $mailService;
    }

    /**
     * Création de mandat
     * @param Mandate $mandate
     * @return void
     */
    public function mandate(Mandate $mandate)
    {
        //Script d'envoi de mail
        if ($mandate->getHouse()->getOwner()->getEmail()) {
            $this->mailService->email($mandate->getHouse()->getOwner()->getEmail(), [
                'mandate' => $mandate,
                'user' => $mandate->getHouse()->getOwner()->getUser(),
                'setting' => $mandate->getAgency()->getSetting()
            ], $mandate->getAgency()->getNom() . ' - Création de votre mandat', 3, 'mail/client/owner/_mandat.html.twig', $mandate->getAgency());
        }
    }

    /**
     * Renouvellement du mandat
     * @param RenewMandate $renew
     * @return void
     */
    public function renewMandate(RenewMandate $renew)
    {
        //Script d'envoi de mail 
        if ($renew->getMandate()->getHouse()->getOwner()->getEmail()) {
            $this->mailService->email($renew->getMandate()->getHouse()->getOwner()->getEmail(), [
                'renew' => $renew,
                'user' => $renew->getMandate()->getHouse()->getOwner()->getUser(),
                'setting' => $renew->getAgency()->getSetting()
            ], $renew->getAgency()->getNom() . ' - Renouvellement de votre mandat', 3, 'mail/client/owner/_renew.html.twig', $renew->getAgency());
        }
    }

    /**
     * Résiliation du mandat
     * @param object $data
     * @param TerminateMandate $terminate
     * @return void
     */
    public function terminate(TerminateMandate $terminate)
    {
        //Script d'envoi de mail 
        if ($terminate->getMandate()->getHouse()->getOwner()->getEmail()) {
            $this->mailService->email($terminate->getMandate()->getHouse()->getOwner()->getEmail(), [
                'terminate' => $terminate,
                'user' => $terminate->getMandate()->getHouse()->getOwner()->getUser(),
                'setting' => $terminate->getAgency()->getSetting()
            ], $terminate->getAgency()->getNom() . ' - Résiliation de votre mandat', 3, 'mail/client/owner/_terminate.html.twig', $terminate->getAgency());
        }
    }

    /**
     * Reversement de bien
     * @param object $data
     * @param Repayment $repayment
     * @return void
     */
    public function repayment(Repayment $repayment)
    {
        //Script d'envoi de mail
        if ($repayment->getHouse()->getOwner()->getEmail()) {
            $this->mailService->email($repayment->getHouse()->getOwner()->getEmail(), [
                'repayment' => $repayment,
                'user' => $repayment->getHouse()->getOwner()->getUser(),
                'setting' => $repayment->getAgency()->getSetting()
            ], $repayment->getAgency()->getNom() . ' - Paiement du Reversement de votre bien', 3, 'mail/client/owner/_repayment.html.twig', $repayment->getAgency());
        }
    }
}
