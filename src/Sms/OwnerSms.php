<?php

namespace App\Sms;

use App\Utils\Fonctions;
use App\Entity\Client\Owner;
use App\Services\SmsService;
use App\Entity\Client\Mandate;
use App\Entity\Client\Repayment;
use App\Entity\Client\RenewMandate;
use App\Entity\Client\PaymentRepayment;
use App\Entity\Client\TerminateMandate;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingSmsRepository;

class OwnerSms
{
    private $em;
    public $fonctions;
    private $smsService;
    private $settingSmsRepository;
    private $messageError = "Les notifications n'ont pas été envoyés";

    public function __construct(
        Fonctions $fonctions,
        SmsService $smsService,
        EntityManagerInterface $em,
        SettingSmsRepository $settingSmsRepository
    ) {
        $this->em = $em;
        $this->fonctions = $fonctions;
        $this->smsService = $smsService;
        $this->settingSmsRepository = $settingSmsRepository;
    }

    /**
     * Ajout d'un propriétaire
     * @param Owner $owner
     * @return void
     */
    public function create(Owner $owner)
    {
        try {
            $agency = $owner->getAgency();
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $owner->getTelephone();
            $msgSMS = $sms->getAkwaba();
            $title = 'Cliquez ici pour accéder à notre application mobile . <a href=""></a>';
            $tab = [
                'Z_NOM' => $owner->getNom(),
                'Z_MDP' => $telephone,
                'Z_LOGIN' => $owner->getEmail(),
                'Z_TITRE' => $title,
            ];
            $content = Fonctions::replace($tab, $msgSMS);
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Paiement du reversement
     * @param Repayment $repayment
     * @return void
     */
    public function repayment(PaymentRepayment $payment)
    {
        try {
            $agency = $payment->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $invoice = $payment->getInvoice();
                $owner = $invoice->getRepayment()->getOwner();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $owner->getTelephone();
                $title = 'Paiement du reversement concernant  : ' . $invoice->getLibelle();
                $content = "Nous vous informons que votre paiement du réversement de votre bien a été effectué avec succès.,
                N° du type reversement : " . $payment->getCode() . "Période : " . $invoice->getRepayment()->getDateD() - $invoice->getRepayment()->getDateF() .
                    "Date de paiement : " . $payment->getCreatedAt()  . "Bien concerné : " . $invoice->getRepayment()->getHouse()->getNom()
                    . "Montant de Reversement : " . number_format($payment->getMontant()) . $payment->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * Création de mandat
     * @param Mandate $mandate
     * @return void
     */
    public function mandate(Mandate $mandate)
    {
        try {
            $agency = $mandate->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $owner = $mandate->getHouse()->getOwner();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $owner->getTelephone();
                $title = 'Création de votre mandat  : ' . $mandate->getLibelle();
                $content = "Nous vous informons de la création avec succès de votre mandat de gestion.,
                N° du type de mandat de gestion : " . $mandate->getCode() . "Période : " . $mandate->getDateD() - $mandate->getDateF() .
                    "Date de signature : " . $mandate->getdate() . "Bien concerné : " . $mandate->getdate();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * Renouvellement du mandat
     * @param RenewMandate $renewMandate
     * @return void
     */
    public function renewMandate(RenewMandate $renewMandate)
    {
        try {
            $agency = $renewMandate->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $owner = $renewMandate->getMandate()->getHouse()->getOwner();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $owner->getTelephone();
                $title = 'Renouvellement de votre mandat  : ' . $renewMandate->getCode();
                $content = "Nous vous informons que votre mandat de gestion a été renouvelé avec succès.,
                N° du type de mandat de gestion : " . $renewMandate->getCode() . "Période : " . $renewMandate->getDateD() - $renewMandate->getDateF() .
                    "Date de signature du mandat renouveller : " . $renewMandate->getdate() . "Bien concerné : " . $renewMandate->getdate()
                    . "Montant facture renouvellement : " . number_format($renewMandate->getMontantCom(0, ' ', ' ')) . $renewMandate->getMandate()->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    /**
     * Résiliation du mandat
     * @param TerminateMandate $terminate
     * @return void
     */

    public function terminate(TerminateMandate $terminate)
    {
        try {
            $agency = $terminate->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $owner = $terminate->getMandate()->getHouse()->getOwner();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $owner->getTelephone();
                $title = 'Paiement du reversement concernant  : ' . $terminate->getLibelle();
                $content = "Nous vous informons que votre mandat de gestion a été résilié avec succès.,
                N° du type de mandat de gestion : " . $terminate->getCode() . "Période : " . $terminate->getMandate()->getdate() .
                    "Date de Résiliation : " . $terminate->getdate() . "Bien concerné : " . $terminate->getdate();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }
}
