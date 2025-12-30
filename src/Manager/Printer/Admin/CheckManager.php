<?php

namespace App\Manager\Printer\Admin;

use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Response;

class CheckManager
{
    private $userRepository;
    private $agencyRepository;
    public function __construct(
        AgencyRepository $agencyRepository,
        UserRepository $userRepository
    ) {
        $this->agencyRepository = $agencyRepository;
        $this->userRepository = $userRepository;
    }

    public function checkRequirements(string $userKey)
    {
        $user = $this->userRepository->findOneByUuid($userKey);
        if (!$user) {
            throw new ExceptionApi('Vous n\'avez pas les droits nécessaire pour acceder à cette ressource.',
                ['msg' => 'Vous n\'avez pas les droits nécessaire pour acceder à cette ressource'], Response::HTTP_FORBIDDEN);
        }
    }
}
