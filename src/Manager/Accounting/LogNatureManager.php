<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\LogNature;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Repository\Accounting\LogNatureRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class LogNatureManager {

    /** @var User */
    private $user;
    public $em;
    public $accountingLogNatureRepository;
    public $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        LogNatureRepository $accountingLogNatureRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage
    ) { 
        $this->em = $em;
        $this->accountingLogNatureRepository = $accountingLogNatureRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(Request $request, $data) { 
        $this->checkRequirements($data);
        $nature = new LogNature();
        $this->add($nature, $data);

        $this->em->flush();

        return $nature;
    }

    public function add(LogNature $nature, $data) {

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();
                    
        $nature->setCode(strtoupper($data->code))
            ->setLibelle($data->libelle)
            ->setAgency($agency)
        ;

        $this->em->persist($nature);
    }

    public function update(string $uuid, $data) {
        $nature = $this->accountingLogNatureRepository->findOneByUuid($uuid);

        if (!$nature) {
            throw new ExceptionApi(
                'La nature de journal comptable est introuvable.',
                ['msg' => 'La nature de journal comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $nature);

        $this->add($nature, $data);

        return $nature;
    }

    public function delete(string $uuid) {
        $nature = $this->accountingLogNatureRepository->findOneByUuid($uuid);

        if (!$nature) {
            throw new ExceptionApi(
                'La nature de journal comptable est introuvable.',
                ['msg' => 'La nature de journal comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($nature->getIsDeletable()) {
            $this->em->remove($nature);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                'Impossible de supprimer cette nature de journal comptable.',
                ['msg' => 'Impossible de supprimer cette nature de journal comptable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequirements($data, LogNature $nature = null) {

        if (!(isset($data->code))) {
            throw new ExceptionApi(
                'Le code de la nature de journal comptable est requis.',
                ['msg' => 'Le code de la nature de journal comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->libelle))) {
            throw new ExceptionApi(
                'Le libéllé de la nature de journal comptable est requis.',
                ['msg' => 'Le libéllé de la nature de journal comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $exists = $this->accountingLogNatureRepository->findOneByLibelle($data->libelle);

        if (!$nature && $exists) {
            throw new ExceptionApi(
                'Une nature de journal compte existe déjà avec ce libéllé.',
                ['msg' => 'Une nature de journal compte existe déjà avec ce libéllé.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        // if (!(isset($data->agency))) {
        //     throw new ExceptionApi(
        //         'L\'agence est requise.',
        //         ['msg' => 'L\'agence est requise.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // }

        // $agency = is_object($data->agency) ?
        //           $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //           $this->agencyRepository->findOneByUuid($data->agency);

        // if (!$agency) {
        //     throw new ExceptionApi(
        //         'L\'agence est introuvable.',
        //         ['msg' => 'L\'agence est introuvable.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // } 

        $agency = $this->user->getAgency();

        if (!$agency) {
            throw new ExceptionApi(
                'L\'agence est introuvable. Il se peut que l\'utilisateur connecté ne soit lié à aucune agence.',
                ['msg' => 'L\'agence est introuvable. Il se peut que l\'utilisateur connecté ne soit lié à aucune agence.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}