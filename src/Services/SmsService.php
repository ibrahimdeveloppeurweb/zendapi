<?php

namespace App\Services;

use App\Utils\Fonctions;
use App\Entity\Extra\Send;
use App\Entity\Admin\Agency;
use Doctrine\ORM\EntityManagerInterface;

class SmsService
{
    private $em;
    private $fonctions;
    public function __construct(
        Fonctions $fonctions,
        EntityManagerInterface $em

    ) {
        $this->em = $em;
        $this->fonctions = $fonctions;
    }

    /**
     * Add fonction d'ajout
     * @param Agency|null $agency
     * @param string $title
     * @param string $content
     * @param array|null $digits
     * @param \Datetime $date
     * @return void
     */
    public function sms(?Agency $agency, string $title, string $content, ?array $digits, \Datetime $date)
    {
        $check = !$agency ? true : $this->fonctions->checkSmsCompte($agency);
        // $check = true;
        if ($check) {

            $checkedDigits = [];

            foreach ($digits as $digit) {
                $checkedDigits[] = $this->normalizePhone($digit);
            }

            $sms = new Send();
            $sms->setTitre($title);
            $sms->setMessage($content);
            $sms->setDestinataire($checkedDigits);
            $sms->setType(Send::TYPE['SMS']);
            $sms->setEtat(Send::ETAT['ATTENTE']);
            $sms->setDate($date);
            $sms->setAgency($agency);
            $this->em->persist($sms);
            $this->em->flush();
        }
    }

    public function normalizePhone(string $digits, string $officialIndicatif = '225'): string
    {
        // Nettoyage basique : espaces, tirets, parenthèses
        $digits = preg_replace('/[\s\-\(\)]/', '', $digits);

        // Supprimer tous les "+" qui pourraient traîner
        $digits = ltrim($digits, '+');

        // Si le numéro commence par un indicatif quelconque à 2 ou 3 chiffres (ex. 229, 223, 225)
        // On retire toujours les 3 premiers chiffres si ce sont des digits
        if (preg_match('/^\d{3}/', $digits)) {
            $digits = substr($digits, 3);
        }

        // Si commence par 0 → format local : retirer le 0
        /*if (strpos($digits, '0') === 0) {
            $digits = substr($digits, 1);
        }*/

        // Reconstruit le numéro propre avec l’indicatif officiel imposé
        return $officialIndicatif . $digits;
    }

}
