<?php

namespace App\Manager\Admin;

use Twig\Environment;
use App\Utils\Fonctions;
use App\Entity\Extra\Send;
use App\Entity\Admin\User;
use App\Helpers\DateHelper;
use App\Entity\Admin\Agency;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CountryRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Extra\SettingSmsRepository;
use App\Repository\Extra\SettingMailRepository;

class SMSManager
{
    private $em;
    private $templating;
    private $countryRepository;
    private $settingRepository;
    private $settingSmsRepository;
    private $settingMailRepository;
    private $messageError = "Les notifications n'ont pas été envoyés";
    public function __construct(
        SettingSmsRepository $settingSmsRepository,
        SettingMailRepository $settingMailRepository,
        EntityManagerInterface $em,
        SettingRepository $settingRepository,
        Environment $templating,
        CountryRepository $countryRepository
    ) {
        $this->em = $em;
        $this->templating = $templating;
        $this->settingRepository = $settingRepository;
        $this->countryRepository = $countryRepository;
        $this->settingSmsRepository = $settingSmsRepository;
        $this->settingMailRepository = $settingMailRepository;
    }
    
    public function forgotPassword(User $user, $password)
    {
        try {        
            $agency = $user->getAgency();
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $mail = $this->settingMailRepository->findBySetting($agency);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();          
            $msgSMS = $sms->getForgotPassword();
            $mailSMS = $mail->getForgotPassword();
            $tab = [
                'Z_NOM' => $user->getNom(),
                'Z_MDP' => $password,
            ];
            $smsCont = Fonctions::replace($tab, $msgSMS);
            $mailCont = Fonctions::replace($tab, $mailSMS);            
            $contact[] = $telephone;
            $contactMail[] =  $user->getEmail();
            $titre = 'MOT DE PASSE REINITIALISE';
            $setting = $agency ? $agency->getSetting() : $this->settingRepository->findOneByAgency(null);
           
            $html = $this->templating->render('mail/admin/_resetPassword.html.twig', [
                'titre' => $titre,
                'message' => $mailCont,
                'setting' => $setting
            ]); 
            
            $this->sendSms($agency, $titre, $smsCont, $contact, $date);
            $this->sendMail($agency, $titre, $mailCont, $contactMail, $date, $html);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }

    public function paiement($payment)
    {
        try {
            $agency = $payment->getAgency();
            $subscription = $payment->getSubscription();
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $mail = $this->settingMailRepository->findBySetting($agency);
            $telephone = $agency->getContact();
            $month = DateHelper::MONTH_YEAR($subscription->getDate());
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $titre = 'PAIEMENT DE FACTURE: '.$subscription->getLibelle();
            $msgSMS = $sms->getPaiement();
            $mailSMS = $mail->getPaiement();
            $tab = [
                'Z_TITRE' => $titre,
                'Z_NOM' => $agency->getNom(),
                'Z_MOIS' => $month,
                'Z_MONTANT' => number_format($payment->getMontant(), 2, ',', ' '),
                'Z_DATE' => $payment->getDate()->format('d-m-Y')
            ];
            $msg = Fonctions::replace($tab, $msgSMS);
            $mailCont = Fonctions::replace($tab, $mailSMS);
            $contact[] = $telephone;
            $contactMail[] =  $agency->getEmail();
            $smsCont = Fonctions::replace($tab, $msgSMS);
            $mailCont = Fonctions::replace($tab, $mailSMS);
            $setting = $agency->getSetting();        
            $html = $this->templating->render('mail/admin/_paiement.html.twig', [
                'titre' => $titre,
                'message' => $mailCont,
                'setting' => $setting,
                'payment' => $payment
            ]);
        
            $this->sendSms($agency, $titre, $smsCont, $contact, $date);
            $this->sendMail($agency, $titre, $mailCont, $contactMail, $date, $html);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }    
    }
    
    public function ticket(Agency $agency, $data)
    {
        try {
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $mail = $this->settingMailRepository->findBySetting($agency);
            $country = $this->countryRepository->findOneByUuid($data->country);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $agency->getContact();            
            $msgSMS = $sms->getAkwaba();
            $mailSMS = $mail->getAkwaba();
            $tab = [
                'Z_DATE' => $data->nom,
                'Z_MOTIF' => $data->motif,
                'Z_TICKET_ID' => $data->email,
            ];
            $msg = Fonctions::replace($tab, $msgSMS);
            $contact[] = $telephone;
            $contactMail[] =  $agency->getEmail();
            $smsCont = Fonctions::replace($tab, $msgSMS);
            $mailCont = Fonctions::replace($tab, $mailSMS);
            $setting = $agency->getSetting(); 
            $titre = 'TICKET';       
            $html = $this->templating->render('mail/admin/_ticket.html.twig', [
                'titre' => $titre,
                'message' => $mailCont,
                'setting' => $setting,
                'agency' => $agency
            ]);
        
            $send = new Send();
            $send->setTitre('AKWABA');
            $send->setMessage($msg);
            $send->setDestinataire($contact);
            $send->setType(Send::TYPE['SMS']);
            $send->setEtat(Send::ETAT['ATTENTE']);
            $send->setDate($date);
            $this->em->persist($send);
            $this->em->flush();
            return "SMS envoyé avec succès";

            $mail = new Send();
            $mail->setTitre($titre);
            $mail->setMessage($mailCont);
            $mail->setDestinataire($contactMail);
            $mail->setTemplate($html);
            $mail->setType(Send::TYPE['MAIL']);
            $mail->setEtat(Send::ETAT['ATTENTE']);
            $mail->setDate($date);
            $mail->setAgency($agency);
            $this->em->persist($mail);
        } catch (\Exception $e) {
            return $this->messageError;
        }    
    }

    public function anniversaire(Agency $agency, $data)
    {
        try {
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $mail = $this->settingMailRepository->findBySetting($agency);
            $country = $this->countryRepository->findOneByUuid($data->country);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $msgSMS = $sms->getAkwaba();
            $mailSMS = $mail->getAkwaba();
            $telephone = $agency->getContact();            

            $tab = [
                'Z_NOM' => $data->nom,
                'Z_AGENCY' => $data->getAgency(),
            ];
            $msg = Fonctions::replace($tab, $msgSMS);
            $contact[] = $telephone;
            $contactMail[] =  $data->email;
            $mailCont = Fonctions::replace($tab, $mailSMS);
            $setting = $agency->getSetting(); 
            $titre = 'ANNIVERSAIRE';       
            $html = $this->templating->render('mail/admin/_anniversaire.html.twig', [
                'titre' => $titre,
                'message' => $mailCont,
                'setting' => $setting,
                'agency' => $agency
            ]);
        
            $send = new Send();
            $send->setTitre('AKWABA');
            $send->setMessage($msg);
            $send->setDestinataire($contact);
            $send->setType(Send::TYPE['SMS']);
            $send->setEtat(Send::ETAT['ATTENTE']);
            $send->setDate($date);
            $this->em->persist($send);
            
            $mail = new Send();
            $mail->setTitre('AKWABA');
            $mail->setMessage($msg);
            $mail->setTemplate($html);
            $mail->setDestinataire($contactMail);
            $mail->setType(Send::TYPE['MAIL']);
            $mail->setEtat(Send::ETAT['ATTENTE']);
            $mail->setDate($date);
            $this->em->persist($mail);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }    
    }

    public function sendSms($agency, $titre, $smsCont, $contact, $date)
    {
        $sms = new Send();
        $sms->setTitre($titre);
        $sms->setMessage($smsCont);
        $sms->setDestinataire($contact);
        $sms->setType(Send::TYPE['SMS']);
        $sms->setEtat(Send::ETAT['ATTENTE']);
        $sms->setDate($date);
        $sms->setAgency($agency);
        $this->em->persist($sms);
    }

    public function sendMail($agency, $titre, $mailCont, $contactMail, $date, $html)
    {
        $mail = new Send();
        $mail->setTitre($titre);
        $mail->setMessage($mailCont);
        $mail->setDestinataire($contactMail);
        $mail->setTemplate($html);
        $mail->setType(Send::TYPE['MAIL']);
        $mail->setEtat(Send::ETAT['ATTENTE']);
        $mail->setDate($date);
        $mail->setAgency($agency);
        $this->em->persist($mail);
    }
}
