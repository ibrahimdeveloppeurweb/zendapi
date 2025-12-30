<?php

namespace App\Mailing;

use App\Services\MailService;
use App\Entity\Client\Recommandation;
use App\Repository\Admin\UserRepository;

class OthersMailing
{
    private $userRepository;
    private $mailService;
    public function __construct(
        MailService $mailService,
        UserRepository $userRepository
    ) {
        $this->userRepository = $userRepository;
        $this->mailService = $mailService;
    }


    /**
     * Recommandation
     * @param Recommandation $recommandation
     * @return void
     */
    public function recommendation(Recommandation $recommandation)
    {
        $user = $this->userRepository->findOneBy(['type' => 'ADMIN']);
        //Script d'envoi de mail
        if ($recommandation->getEmail()) {
            $this->mailService->email($recommandation->getEmail(), [
                'recommandation' => $recommandation,
                'bottom' => false,
                'user' => $user
            ], 'Découvrez ZenAPI, la solution de gestion locative qui va changer votre vie', 3, 'mail/client/recommandation/_recommandation.html.twig', null);
        }
    }
}
