<?php

namespace App\Mailing;

use App\Configs\IPConfig;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Services\MailService;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingRepository;

class SecurityMailing
{
    private $em;
    private $ip;
    private $mailService;
    private $settingRepository;
    public function __construct(
        IPConfig $ip,
        MailService $mailService,
        EntityManagerInterface $em,
        SettingRepository $settingRepository
    ) {
        $this->em = $em;
        $this->ip = $ip;
        $this->mailService = $mailService;
        $this->settingRepository = $settingRepository;
    }

    /**
     * Création d'un compte user
     * @param User $user
     * @param string $password
     * @param Agency|null $agency
     * @return void
     */
    public function userCreate(User $user, string $password, ?Agency $agency)
    {
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user, 'password' => $password,
                'agency' => $agency,
                'setting' => $agency->getSetting()
            ], $agency->getNom() . ' - Création d\'un compte utilisateur', 3, 'mail/client/security/_create.html.twig', null);
        }
    }

    /**
     * Modification accès utilisateur
     * @param User $user
     * @param string $password
     * @param Agency|null $agency
     * @return void
     */
    public function userUpdate(User $user, string $password, ?Agency $agency)
    {
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user, 
                'password' => $password,
                'username' => $user->getUsername(),
                'agency' => $agency,
                'setting' => $agency->getSetting()
            ], $agency->getNom() . ' - Modification accès utilisateur', 3, 'mail/client/security/_update.html.twig', null); 
        }
    }

    /**
     * Première connexion du user
     * @param User $user
     * @return void
     */
    public function firstConnexion(User $user)
    {
        //On verifie si l'user est a sa première connexion
        $lastLogin = $user->getLastLogin();
        if (!$lastLogin && $user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'setting' => $user->getAgency()->getSetting()
            ], 'Bienvenue', 3, 'mail/client/security/_akwaba.html.twig', null);
        }
    }

    /**
     * Connexion sur un autre appareil
     * @param User $user
     * @return void
     */
    public function changeIp(User $user)
    {
        $ip = $this->ip->getIp();
        if ($user->getCurrentAdresse() && $user->getEmail()) {
            if ($user->getCurrentAdresse() !== $ip) {
                // Envoi de mail
                $this->mailService->email($user->getEmail(), [
                    'user' => $user,
                    'setting' => $user->getAgency()->getSetting()
                ], $user->getAgency()->getNom() . ' - Accès à votre compte ZenAPI depuis une nouvelle adresse IP', 3, 'mail/client/security/_ip.html.twig', null);

                $user->setlastAdresse($user->getCurrentAdresse());
                $user->setCurrentAdresse($ip);
                $this->em->persist($user);
            }
        } else {
            $user->setCurrentAdresse($ip);
            $user->setLastAdresse($ip);
            $this->em->persist($user);
        }
        $this->em->flush();
    }

    /**
     * Mot de passe oublié
     * @param User $user
     * @param string $password
     * @return void
     */
    public function forgotPassword(User $user, string $password)
    {
        if ($user->getEmail()) {
            $setting = $user->getAgency() ? $user->getAgency()->getSetting() : $this->settingRepository->findAdmin();
            $nom = $user->getAgency() ? $user->getAgency()->getNom() : "Administrateur";
            //Script d'envoi de mail
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'password' => $password,
                'setting' => $setting
            ], $nom .  ' -  Mot de passe oublié', 3, 'mail/client/security/_forgotPassword.html.twig', null);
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
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'password' => $password,
                'setting' => $user->getAgency()->getSetting()
            ], ($user->getAgency() ? $user->getAgency()->getNom() : "Plateforme - administateur") . ' - Reintialiser votre mot de passe', 3, 'mail/client/security/_resetPassword.html.twig', null);
        }
    }

    /**
     * Désactivation de compte user
     * @param User $user
     * @return void
     */
    public function disabled(User $user)
    {
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'setting' => $user->getAgency()->getSetting()
            ], $user->getAgency()->getNom() . ' - Désactivation du compte utilisateur', 3, 'mail/client/security/_disabled.html.twig', null);
        }
    }

    /**
     * Activation de compte user
     * @param User $user
     * @return void
     */
    public function enabled(User $user)
    {
        //Script d'envoi de mail
        if ($user->getEmail()) {
            $this->mailService->email($user->getEmail(), [
                'user' => $user,
                'setting' => $user->getAgency()->getSetting()
            ], $user->getAgency()->getNom() . ' - Activation du compte utilisateur', 3, 'mail/client/security/_enabled.html.twig', null);
        }
    }
}
