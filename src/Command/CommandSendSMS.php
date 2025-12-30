<?php

namespace App\Command;

use App\Services\IAMService;
use App\Utils\Fonctions;
use App\Configs\SMSConfig;
use App\Entity\Extra\Send;
use App\Configs\MailConfig;
use App\Entity\Extra\Setting;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SendRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CommandSendSMS extends Command
{
    protected static $defaultName = 'z:g:sms';

    /** @var EntityManagerInterface */
    private $em;

    /** @var SMSConfig */
    private $SMSConfig;

    /** @var MailConfig */
    private $mailConfig;

    /** @var SendRepository */
    private $sendRepository;

    /** @var SettingRepository */
    private $settingRepository;

    /** @var IAMService */
    private $IAMService;

    public function __construct(
        SMSConfig              $SMSConfig,
        MailConfig             $mailConfig,
        EntityManagerInterface $em,
        SendRepository         $sendRepository,
        SettingRepository      $settingRepository,
        IAMService             $IAMService
    )
    {
        parent::__construct();
        $this->em = $em;
        $this->SMSConfig = $SMSConfig;
        $this->mailConfig = $mailConfig;
        $this->sendRepository = $sendRepository;
        $this->settingRepository = $settingRepository;
        $this->IAMService = $IAMService;
    }

    protected function configure(): void
    {
        $this->setDescription('Tâche cron : envoi des SMS programmés');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->sms($output);
        return Command::SUCCESS;
    }

    /* --------------------------------------------------------------------------
        Gestion des SMS
    ---------------------------------------------------------------------------*/

    public function sms(OutputInterface $output): void
    {
        $attentes = $this->sendRepository->findAttenteSms();
        $now = new \DateTime();

        foreach ($attentes as $sms) {

            $dateSms = $sms->getDate();
            if (!$dateSms || $now < $dateSms) {
                continue;
            }

            $agency = $sms->getAgency();
            $setting = $this->settingRepository->findOneByAgency($agency);

            if (!$setting) {
                $output->writeln('Configuration agence introuvable pour envoi SMS.');
                continue;
            }

            if ($sms->getAgency()) {
                if ($setting->getSenderActivated()) {
                    foreach ($sms->getDestinataire() as $tel) {
                        try {
                            $sender = $setting->getSenderActivated()
                                ? Fonctions::sender($agency)
                                : 'ZenAPI';

                            $output->writeln('Sender SMS =>  ' . $sender);
                            $output->writeln('Destinataire SMS =>  ' . $tel);
                            $resp = $this->IAMService->sendSms(
                                $tel,
                                $sms->getMessage(),
                                $sender
                            );

                            if (is_array($resp) && isset($resp['code']) && $resp['code'] == 200) {
                                $sms->setEtat(Send::ETAT['ENVOYE']);
                                $output->writeln('SMS envoyé au numéro ' . $tel);

                                $this->decrement($setting);
                                $this->em->flush();
                            } else {
                                $sms->setEtat(Send::ETAT['NON-ENVOYE']);
                                $output->writeln('SMS non envoyé au numéro ' . $tel);
                                $this->em->flush();
                            }

                        } catch (\Exception $e) {
                            $output->writeln('Erreur SMS : ' . $e->getMessage());
                            $sms->setEtat(Send::ETAT['NON-ENVOYE']);
                            $this->em->flush();
                        }
                    }
                }
            }
        }
    }

    /* --------------------------------------------------------------------------
        Décrémentation du nombre de SMS restants
    ---------------------------------------------------------------------------*/

    public function decrement(Setting $setting): void
    {
        $nbr = $setting->getNbrSms();

        if ($nbr > 0) {
            $setting->setNbrSms($nbr - 1);
            $this->em->persist($setting);
        }
    }
}



// $resp = $this->SMSConfig->sendAWS($tel, $sms->getMessage()); //Config Amazon AWS
// $resp = $this->SMSConfig->send($tel, $sms->getMessage(), Fonctions::sender($agency), null);
// $resp = $this->SMSConfig->send($tel, $sms->getMessage(), 'ZenAPI CI', null);
/*if ($resp) {
    $sms->setEtat(Send::ETAT['ENVOYE']);
    $output->writeln('sms envoyé au numéro ' . $tel);
    $this->decrement($setting);
    $this->em->flush();
} else {
    $sms->setEtat(Send::ETAT['NON-ENVOYE']);
    $output->writeln('sms non envoyé au numéro ' . $tel);
    $this->em->flush();
}*/

