<?php

namespace App\Sms;

use App\Entity\Admin\Agency;
use App\Services\SmsService;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingSmsRepository;
use App\Utils\Fonctions;

class AgencySms
{
    private $em;
    private $fonctions;
    private $smsService;
    private $messageError = "Les notifications n'ont pas été envoyés";
    public function __construct(
        Fonctions $fonctions,
        SmsService $smsService,
        EntityManagerInterface $em
    ) {
        $this->em = $em;
        $this->fonctions = $fonctions;
        $this->smsService = $smsService;
    }

    /**
     * Test des SENDER ID Agence
     * @param Agency|null $agency
     * @return void
     */
    public function senderTest(?Agency $agency)
    {
        try {
            if($agency) {
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = "0748867578";
                $title = 'TEST '.$agency->getNom();
                $content = 'Nous vous informons que l\'envoi d\'SMS est effective.';
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * jj-Expiration d'abonnement
     * @param Agency $agency
     * @return void
     */
    public function subscriExpiration(Agency $agency)
    {
        try {
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $agency->getContact();
            $title = 'Votre abonnement arrivé à échéance';
            $content = 'Nous vous informons que votre abonnement actuel avec nous expirera bientôt,Date d\'expiration d\'abonnement';
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * Une semaine avant l'expiration de l'abonnement
     * @param Agency $agency
     * @return void
     */
    public function oneWeekBeforeSubscript(Agency $agency)
    {
        try {
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $agency->getContact();
            $title = 'expiration de l\'abonnement  dans une semaine';
            $content = 'Nous vous informons que votre abonnement actuel avec nous expirera dans une semaine,
            Date d\'expiration d\'abonnement :';
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * Après le renouvellement de l'abonnement
     * @param Agency $agency
     * @return void
     */
    public function afterRenewSubscript(Agency $agency)
    {
        try {
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $agency->getContact();
            $title = 'Votre abonnement a bien été renouvelé';
            $content = 'Nous confirmons que votre abonnement a été renouvelé avec succès,
            Date date de début: ,
            Date d\'expiration';
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * Après le paiement de la facture de souscription
     * @param Agency $agency
     * @return void
     */
    public function paymentSubscriptInvoice(Agency $agency)
    {
        try {
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $agency->getContact();
            $title = 'Votre paiement de facture a été effectué';
            $content = 'Nous confirmons que votre paiement a été reçu avec succès,
            Montant total :,
            Date de paiement :';
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }
}
