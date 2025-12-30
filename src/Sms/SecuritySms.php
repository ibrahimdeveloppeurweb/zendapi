<?php

namespace App\Sms;

use App\Utils\Fonctions;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Services\SmsService;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingSmsRepository;

class SecuritySms
{
    private $em;
    private $fonctions;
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
     * Ajout d'un utillisateur
     * @param User $user
     * @param string $password
     * @param Agency|null $agency
     * @return void
     */
    public function create(User $user, string $password, ?Agency $agency)
    {
        try {
            $agency = $user->getAgency();
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $msgSMS = $sms->getAkwaba();
            $title = 'AKWABA';
            $tab = [
                'Z_NOM' => $user->getNom(),
                'Z_MDP' => $password,
                'Z_LOGIN' => $user->getEmail(),
            ];
            $content = Fonctions::replace($tab, $msgSMS);
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Première connexion du user
     * @param User $user
     * @param string $password
     * @return void
     */
    public function firstConnexion(User $user)
    {
        try {
            $agency = $user->getAgency();
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $title = 'Bienvenue';
            $content = "Nous vous souhaitons la Bienvenue " . $user->getCivilite() . " " . $user->getNom();
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Connexion sur un autre appareil
     * @param User $user
     * @return void
     */
    public function changeIp(User $user)
    {
        try {
            $agency = $user->getAgency();
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $title = 'Connexion sur un autre appareil';
            $content = "Nous vous informons qu'un accès à votre compte vient d'être effectué depuis une adresse IP non reconnue.";
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Mot de passe oublié
     * @param User $user
     * @param string $password
     * @return void
     */
    public function forgotPassword(User $user, string $password)
    {
        try {
            $agency = $user->getAgency();
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $title = 'Réinitialisation de mot de passe';
            $content = "Vous trouverez ci après vos nouveau parametre de connexion.,
            Mot de passe :  " . $password;
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Reintialiser mot de passe
     * @param User $user
     * @param string $password
     * @return void
     */
    public function resetPassword(User $user, string $password)
    {
        try {
            $agency = $user->getAgency();
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $title = 'Votre mot de passe a été réinitialisé';
            $content = "Nous vous informons que votre mot de passe a été réinitialisé avec succès., Nouveau mot de passe :" . $password;
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Désactivation de compte user
     * @param User $user
     * @return void
     */
    public function disabled(User $user)
    {
        try {
            $agency = $user->getAgency();
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $title = 'Votre compte a été désactivé';
            $content = 'Nous vous informons que votre compte a été désactivé suite à plusieurs tentatives de connexion infructueuses, veuillez vous rapprochez de votre administateur pour la réactivation';
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }


    /**
     * Activation de compte user
     * @param User $user
     * @return void
     */
    public function enabled(User $user)
    {
        try {
            $agency = $user->getAgency();
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $user->getContact();
            $title = 'Votre compte a été activé';
            $content = 'Nous avons le plaisir de vous informer que votre compte a été activé avec succès.';
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }
}
