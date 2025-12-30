<?php

namespace App\Mailing;

use App\Entity\Admin\User;
use App\Services\MailService;
use App\Entity\Client\Mandate;
use App\Entity\Client\Customer;
use App\Entity\Client\Prospect;
use App\Entity\Client\Activity;
use App\Entity\Client\Abonnement;
use App\Entity\Client\Attribuate;
use App\Entity\Client\Repayment;
use App\Entity\Client\RenewMandate;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\TerminateMandate;

class ProspectMailing
{
    private $mailService;
    public function __construct(MailService $mailService)
    {
        $this->mailService = $mailService;
    }

    // MAILS ASSIGNATIONS (commercial,utilisateur,abonnée)

    /**
     * mail d'assignation envoyé aux commerciaux
     * @param Prospect $prospect
     * @param Attribuate $attribuate
     * @return void
     */
    public function notifAssigmentSendToCommercial(Prospect $prospect, Attribuate $attribuate)
    {
        //Script d'envoi de mail
        if ($prospect->getAttribuates()->getUser()->getEmail()) {
            $this->mailService->email($prospect->getUser()->getEmail(), [
                'commercial' => $prospect->getAttribuates()->getUser()->getNom(),
                'attribuate'=> $attribuate,
                'civilite' => $prospect->getCivilite(),
                'nom'=> $prospect->getNom(),
                'setting' => $user->getAgency()->getSetting()
            ], $prospect->getUser()->getEmail() . ' - Nouvelle affectation', 3, 'mail/client/crm/prospect/_notifAssigmentSendToCommercial.html.twig',);
        }
    }

    /**
     * mail d'assignation envoyé aux utilisateurs     
     * @param User $user
     * @param Prospect $prospect
     * @param Attribuate $attribuate
     * @return void
     */
    public function notifAssigmentSendToUser(User $user , Prospect $prospect, Attribuate $attribuate)
    {
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'prospect' => $prospect,
                'attribuate'=> $attribuate,
                'nom' => $user->getAgency()->getNom(),
                'commercial' => $prospect->getAttribuates()->getUser()->getNom(),
                'setting' => $user->getAgency()->getSetting()
            ], $user->getAgency()->getNom() . ' - Nouvelle affectation', 3, 'mail/client/crm/prospect/_notifAssigmentSendToUser.html.twig',$user->getAgency());
        }
    }

    /**
     * mail d'assignation envoyé aux abonnées
     * @param Prospect $prospect
     * @param Attribuate $attribuate
     * @return void
     */
    public function notifAssigmentSendToSubscriber(Prospect $prospect, Attribuate $attribuate)
    {
        //Script d'envoi de mail
        if ($prospect->getAbonnements()->getUser()->getEmail()) {
            $this->mailService->email($prospect->getAbonnements()->getUser()->getEmail(), [
                'abonnée' => $prospect->getAbonnements()->getUser(),
                'attribuate'=> $attribuate,
                'commercial' => $prospect->getAttribuates()->getUser()->getNom(),
                'prospect' => $prospect
            ], $prospect->getAbonnements()->getUser()->getEmail() . ' - Nouvelle affectation', 3, 'mail/client/crm/prospect/_notifAssigmentSendToSubscriber.html.twig');
        }
    }

    // MAILS D'ABONNEMENTS(abonnées & utilisateurs)

    /**
     * Mail d'abonnements envoyé aux abonnées
     * @param Prospect $prospect
     * @param Abonnement $abonnement
     * @return void
     */
    public function notifsuscribersSendTosubscriber(Prospect $prospect, Abonnement $abonnement)
    {
        //Script d'envoi de mail 
        if ($prospect->getAbonnements()->getUser()->getEmail()) {
            $this->mailService->email($prospect->getAbonnements()->getUser()->getEmail(), [
                'abonnée' => $prospect->getAbonnements()->getUser(),
                'abonnement' => $abonnement,
                'prospect' => $prospect
            ], $prospect->getAbonnements()->getUser()->getEmail() . ' - Abonnement a la chaine du prospect', 3, 'mail/client/crm/prospect/_notifsuscribersSendTosubscriber.html.twig');
        }
    }

    /**
     * Mail des Activités envoyé aux utilisateurs
     * @param object $data
     * @param User $user
     * @param Prospect $prospect
     * @param Activity $prospect
     * @return void
     */
    public function notifActivitiesSendToUser(User $user, Prospect $prospect, Activity $activity )
    {
        //Script d'envoi de mail 
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'prospect' => $prospect,
                'activité'=> $activity
            ], $user->getEmail() . ' -  Activités du prospect', 3, 'mail/client/crm/prospect/_notifActivitiesSendToUser.html.twig');
        }
    }

    // MAILS DE MIGRATION D'ETAPE DU PROSPECT(abonnées & utilisateurs)

    /**
     * Mail concernant la migration envoyé aux Abonnées
     * @param object $data
     * @param Prospect $prospect
     * @return void
     */
    public function notifMigrationSendToSuscribers(Prospect $prospect)
    {
        //Script d'envoi de mail
        if ($prospect->getAbonnements()->getUser()->getEmail()) {
            $this->mailService->email($prospect->getAbonnements()->getUser()->getEmail(), [
                'Abonnée' => $prospect->getAbonnements()->getUser(),
                'prospect' => $prospect,
            ], $prospect->getAbonnements()->getUser()->getEmail() . ' - Changement de pipe : prospect : nouveau pipe', 3, 'mail/client/crm/prospect/_notifMigrationSendToSuscribers.html.twig');
        }
    }

    
    // /**
    //  * Mail concernant la migration envoyé aux utilisateurs
    //  * @param object $data
    //  * @param User $user
    //  * @return void
    //  */
    // public function notifMigrationSendToUser(User $user)
    // {
    //     //Script d'envoi de mail
    //     if ($user->getEmail()) {
    //         $this->mailService->email($user->getEmail(), [
    //             'user' => $user
    //         ], $user->getEmail() . ' - Migration effectué', 3, 'mail/client/crm/prospect/_NotifMigrationSendToUser.html.twig');
    //     }
    // }


    //MAILS DE CONVERSION DU PROSPECT EN CLIENT (abonnées & utilisateurs and client)

    // /**
    //  * Mail concernant la convertion envoyé aux abonnées
    //  * @param object $data
    //  * @param Prospect $prospect
    //  * @return void
    //  */
    // public function NotifConversionSendToSuscribers(Prospect $prospect)
    // {
    //     //Script d'envoi de mail
    //     if ($prospect->getAbonnements()->getUser()->getEmail()) {
    //         $this->mailService->email($prospect->getAbonnements()->getUser()->getEmail(), [
    //             'abonnée' => $prospect,
    //         ], $repayment->getAgency()->getNom() . ' - Felicitation vous avez un nouveau client', 3, 'mail/client/crm/prospect/_NotifConversionSendToSuscribers.html.twig');
    //     }
    // }

    /**
     * Mail concernant la convertion en clent envoyé aux utilisateurs
     * @param object $data
     * @param User $user
     * @param Prospect $prospect
     * @return void
     */
    public function notifConversionSendToUser(User $user, Prospect $prospect)
    {
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'prospect' => $prospect
            ], $user->getEmail() . ' - Convertion de prospect en Client', 3, 'mail/client/crm/prospect/_notifConversionSendToUser.html.twig');
        }
    }

    /**
     * Mail concernant la convertion en client envoyé au prospect desormais client 
     * @param object $data
     * @param Customer $customer
     * @return void
     */
    public function notifConversionSendToClient(Customer $customer)
    {
        //Script d'envoi de mail
        if ($folder->getCustomer()->getUser()->getEmail()) {
            $this->mailService->email($folder->getCustomer()->getUser()->getEmail(), [
                'client' => $customer,
            ], $folder->getCustomer()->getUser()->getEmail() . ' - Bienvenu au client', 3, 'mail/client/crm/prospect/_notifConversionSendToClient.html.twig');
        }
    }
}
