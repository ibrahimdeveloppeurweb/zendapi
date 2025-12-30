<?php

namespace App\Mailing;

use App\Entity\Admin\Agency;
use App\Services\MailService;
use App\Entity\Admin\Subscription;
use App\Entity\Client\Contract;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\SettingRepository;

class AgencyMailing
{
    private $mailService;
    private $userRepository;
    private $settingRepository;
    private $msgError = "Les notifications n'ont pas été envoyés";
    public function __construct(
        MailService $mailService,
        UserRepository $userRepository,
        SettingRepository $settingRepository
    ) {
        $this->mailService = $mailService;
        $this->userRepository = $userRepository;
        $this->settingRepository = $settingRepository;
    }


    /**
     * Bienvenue
     * @param Agency $agency
     * @return void
     */
    public function create(Agency $agency)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        $setting = $this->settingRepository->findOneByAgency($agency);
        //Script d'envoi de mail
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'agency' => $agency,
                'user' => $user,
                'setting' => $setting
            ], 'NOUVELLE AGENCE - ' . $agency->getNom(), 3, 'mail/client/agency/_create.html.twig', null);
        }
    }

    /**
     * Mails pour les commerciaux
     * @param Agency $agency
     * @return void
     */
    public function prospect(Agency $agency)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        //Script d'envoi de mail
        $this->mailService->email('a.niando@prodestic.net', [
            'agency' => $agency,
            'setting' => $agency->getSetting(),
            'user' => $user
        ], 'Nouveau prospect depuis le site web', 3, 'mail/client/agency/_prospect.html.twig', null);
    }

    /**
     * Première etape de creation
     * @param Agency $agency
     * @return void
     */
    public function beginnigOfCreate(Agency $agency)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        //Script d'envoi de mail
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'agency' => $agency,
                'setting' => $agency->getSetting(),
                'user' => $user
            ], 'Activation de votre compte', 3, 'mail/client/agency/_beginnigOfCreate.html.twig', null);
        }
    }

    /**
     * jj-Expiration d'abonnement
     * @param Agency $agency
     * @param Subscription $subscription
     * @return void
     */
    public function subscriExpiration(Agency $agency, Subscription $subscription)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        //Script d'envoi de mail
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'agency' => $agency,
                'subscription' => $subscription,
                'setting' => $agency->getSetting(),
                'user' => $user
            ], 'Expiration de votre abonnement - ', 3, 'mail/client/agency/_subscriExpiration.html.twig', null);
        }
    }



    /**
     * Une semaine avant l'expiration de l'abonnement
     * @param Agency $agency
     * @param Subscription $subscription
     * @return void
     */
    public function oneWeekBeforeSubscript(Agency $agency, Subscription $subscription)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        //Script d'envoi de mail
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'agency' => $agency,
                'subscription' => $subscription,
                'setting' => $agency->getSetting(),
                'user' => $user,
            ], 'Rappel de l\'expiration de votre abonnement dans une semaine - ', 3, 'mail/client/agency/_oneWeekBeforeSubscript.html.twig', null);
        }
    }

    /**
     * Après le renouvellement de l'abonnement 
     * @param Agency $agency
     * @param Subscription $subscription
     * @return void
     */
    public function afterRenewSubscript(Agency $agency, Subscription $subscription)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        //Script d'envoi de mail
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'setting' => $agency->getSetting(),
                'agency' => $agency,
                'subscription' => $subscription,
                'user' => $user
            ], 'Confirmation de renouvellement de votre abonnement - ', 3, 'mail/client/agency/_afterRenewSubscript.html.twig', null);
        }
    }

    /**
     * Après le paiement de la facture de souscription
     * @param Agency $agency
     * @param Subscription $subscription
     * @return void
     */
    public function paymentSubscriptInvoice(Agency $agency, Subscription $subscription)
    {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        //Script d'envoi de mail
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'agency' => $agency,
                'subscription' => $subscription,
                'user' => $user
            ], 'Confirmation de paiement de votre facture d\'abonnement - ', 3, 'mail/client/agency/_paymentSubscriptInvoice.html.twig', null);
        }
    }

    /**
     * Notification d'échéance de contrat
     * @param Agency $agency
     * @param Contract $contract
     * @param int $days
     * @return void
     */
    public function echeanceContract(Agency $agency, Contract $contract, int $days) {
        $user = $this->userRepository->findOneBy(['agency' => $agency, 'type' => 'ADMIN']);
        if ($agency->getEmail()) {
            $this->mailService->email($agency->getEmail(), [
                'agency' => $agency,
                'contract' => $contract,
                'tenant' => $contract->getTenant() ? $contract->getTenant() : null,
                'days' => $days,
                'user' => $user
            ], 'Notification échéance du contrat n° ' . $contract->getCode(), 3, 
            'mail/client/agency/echeance_contract.html.twig', $agency);
        }
    }
}
