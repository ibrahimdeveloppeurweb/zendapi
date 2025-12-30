<?php

namespace App\Command;

use App\Repository\Extra\SettingSmsRepository;
use App\Sms\TenantSms;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class CommandNormaliseSMS extends Command
{
    private $em;
    private $agencyRepository;
    private $settingSmsRepository;

    protected static $defaultName = 'z:g:n:sms';
    public function __construct(
        TenantSms $tenantSms,
        EntityManagerInterface $em,
        AgencyRepository $agencyRepository,
        SettingSmsRepository $settingSmsRepository
    ) {
        parent::__construct();
        $this->em  = $em;
        $this->agencyRepository = $agencyRepository;
        $this->settingSmsRepository = $settingSmsRepository;
    }

    protected function configure(): void
    {
        // ...
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return integer
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln("Normalisation des SMS...");
        $this->command();
        $output->writeln("La normalisation des SMS s'est déroulée avec succès.");
        return Command::SUCCESS;
    }

    public function command()
    {
        $agencies = $this->agencyRepository->findAll();
        $batchSize = 10;
        $total = count($agencies);

        for ($i = 0; $i < $total; $i += $batchSize) {

            $batch = array_slice($agencies, $i, $batchSize);

            foreach ($batch as $agency) {

                $settingSms = $this->settingSmsRepository->findBySetting($agency);

                if ($settingSms) {

                    $old_akwaba = "Felicitation, Z_NOM, votre compte à été crée. Votre login: Z_LOGIN,Mdp: Z_MDP. vous devez changer le mot de passe à votre première connexion.";
                    $old_forgot_password = "Felicitation, Z_NOM, votre Mot de passe a été reinitialisé avec success. Votre nouveau Mdp: Z_MDP. vous devez changer le mot de passe à votre première connexion.";
                    $old_facture = "Z_NOM, Z_DEPOSANT a déposé  la somme de Z_MONTANT le Z_DATE pour le Z_TITRE il vous reste Z_RESTE comme impayé";
                    $old_reversement = "Z_NOM votre reversement du mois de Z_MOIS a été effectue il vous reste la somme de Z_RESTE comme impayé";
                    $old_paiement = "Bonjour Z_NOM; Z_TITRE; Mnt: Z_MONTANT; Reste: Z_RESTE; Date: Z_DATE;";
                    $old_contrat = "Z_NOM, Z_LOCATIVE; Loyer: Z_LOYERS; Debut: Z_DEBUT_CONTRAT; Fin: Z_FIN_CONTRAT; Facture d'entrée: Z_FACTURE_ENTRE. Merci de nous faire confiance.";
                    $old_ticket = "Vous avez émis une reclamation le Z_DATE concernant Z_MOTIF, le numéro du ticket est Z_TICKET_ID";
                    $old_anniversaire = "Bonjour Z_NOM, votre agence Z_AGENCY vous souhaites un joyeux anniversaire.";
                    $old_avis = "Bonjour Z_NOM, Z_TITRE. Vous devez régler la somme de Z_MONTANT";


                    $new_akwaba = "Z_AGENCY : Félicitations Z_CIVILITE Z_NOM, votre compte a été créé. Login : Z_LOGIN, Mot de passe : Z_MDP. Vous devrez modifier ce mot de passe à votre première connexion.";
                    $new_forgot_password = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, votre mot de passe a été réinitialisé avec succès. Nouveau mot de passe : Z_MDP. Vous devrez le modifier à votre première connexion.";
                    $new_facture = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, Z_DEPOSANT a déposé Z_MONTANT le Z_DATE pour Z_TITRE. Il reste un impayé de Z_RESTE.";
                    $new_reversement = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, votre reversement du mois de Z_MOIS a été effectué. Il vous reste Z_RESTE comme impayé.";
                    $new_paiement = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, Z_TITRE. Montant : Z_MONTANT. Reste : Z_RESTE. Date : Z_DATE.";
                    $new_contrat = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, contrat Z_LOCATIVE. Loyer : Z_LOYERS. Début : Z_DEBUT_CONTRAT. Fin : Z_FIN_CONTRAT. Facture d’entrée : Z_FACTURE_ENTRE. Merci de votre confiance.";
                    $new_ticket = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, vous avez émis une réclamation le Z_DATE concernant Z_MOTIF. Numéro du ticket : Z_TICKET_ID.";
                    $new_anniversaire = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, votre agence vous souhaite un joyeux anniversaire.";
                    $new_avis = "Z_AGENCY : Bonjour Z_CIVILITE Z_NOM, Z_TITRE. Vous devez régler la somme de Z_MONTANT.";

                    if ($settingSms->getAkwaba() === $old_akwaba)
                    {
                        $settingSms->setAkwaba($new_akwaba);
                    }

                    if ($settingSms->getForgotPassword() === $old_forgot_password)
                    {
                        $settingSms->setForgotPassword($new_forgot_password);
                    }

                    if ($settingSms->getFacture() === $old_facture)
                    {
                        $settingSms->setFacture($new_facture);
                    }

                    if ($settingSms->getReversement() === $old_reversement)
                    {
                        $settingSms->setReversement($new_reversement);
                    }

                    if ($settingSms->getPaiement() === $old_paiement)
                    {
                        $settingSms->setPaiement($new_paiement);
                    }

                    if ($settingSms->getContrat() === $old_contrat)
                    {
                        $settingSms->setContrat($new_contrat);
                    }

                    if ($settingSms->getTicket() === $old_ticket)
                    {
                        $settingSms->setTicket($new_ticket);
                    }

                    if ($settingSms->getAnniversaire() === $old_anniversaire)
                    {
                        $settingSms->setAnniversaire($new_anniversaire);
                    }

                    if ($settingSms->getAvis() === $old_avis)
                    {
                        $settingSms->setAvis($new_avis);
                    }

                    $this->em->persist($settingSms);
                }
            }

            $this->em->flush();
            $this->em->clear();  // permet d’éviter la surcharge mémoire sur de gros volumes
        }
    }
}

