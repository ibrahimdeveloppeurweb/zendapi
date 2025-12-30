<?php

namespace App\Manager\Printer\Client;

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

    /**
     * @param string|null $agencyKey
     * @param string|null $userKey
     * @return void
     */
    public function checkRequirements(?string $agencyKey, ?string $userKey)
    {
        $agency = $this->agencyRepository->findOneByUuid($agencyKey);
        if (isset($agencyKey) && !$agency) {
            throw new ExceptionApi('Désolé vous ne pouvez accéder à cette ressource.',
                ['msg' => 'Désolé vous ne pouvez accéder à cette ressource'], Response::HTTP_FORBIDDEN);
        }
        $user = $this->userRepository->findOneByUuid($userKey);
        if (isset($agencyKey) && !$user) {
            throw new ExceptionApi('Vous n\'avez pas les droits nécessaire pour acceder à cette ressource.',
                ['msg' => 'Vous n\'avez pas les droits nécessaire pour acceder à cette ressource'], Response::HTTP_FORBIDDEN);
        }
    }
}
