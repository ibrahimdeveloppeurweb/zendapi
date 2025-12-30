<?php

namespace App\Sms;

use App\Services\SmsService;
use App\Entity\Client\Recommandation;
use Doctrine\ORM\EntityManagerInterface;

class OthersSms
{
    private $em;
    private $smsService;
    private $messageError = "Les notifications n'ont pas été envoyés";
    public function __construct(
        SmsService $smsService,
        EntityManagerInterface $em
    ) {
        $this->em = $em;
        $this->smsService = $smsService;
    }

    /**
     * Ajout d'un client
     * @param Recommandation $recommandation
     * @return void
     */
    public function recommendation(Recommandation $recommandation)
    {
        try {
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $recommandation->getContact();
            $title = 'Découvrez ZenAPI, la solution de gestion locative qui va changer votre vie !';
            $content = "Hello " . $recommandation->getNom() . ", je voulais partager une trouvaille géniale pour les proprios : ZenAPI, C'est un outil de gestion locative ultra pratique. Fais un tour sur zenapi.net et dis-moi si ça te plaît. À très vite ! " . $recommandation->getInitiateur();
            $contact[] = ($recommandation->getCountry() ? "+".$recommandation->getCountry()->getIndicatif() : "+225") . $telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->messageError;
        }
    }
}
