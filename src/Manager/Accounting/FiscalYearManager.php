<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\FiscalYear;
use App\Entity\Accounting\TvaAccount;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\FiscalYearRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FiscalYearManager {

    /** @var User */
    private $user;
    public $em;
    public $fiscalYearRepository;
    public $trusteeRepository;
    public $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        FiscalYearRepository $fiscalYearRepository,
        TrusteeRepository $trusteeRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage
    ) { 
        $this->em = $em;
        $this->fiscalYearRepository = $fiscalYearRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(Request $request, $data) {

        $this->checkRequirements($data);
        $fiscal = new FiscalYear();
        $this->add($fiscal, $data);

        $this->em->flush();

        return $fiscal;
    }

    public function add(FiscalYear $fiscal, $data) { 

        $trustee = is_object($data->trustee) ? 
                $this->trusteeRepository->findOneByUuid($data->trustee->uuid) :
                $this->trusteeRepository->findOneByUuid($data->trustee)
        ;

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();

        $fiscal
        ->setEtat(EntityHelper::ETAT['ACTIF'])
        ->setAgency($agency)
        ->setTrustee($trustee)
        ;

        $this->em->persist($fiscal);
    }

    public function update(string $uuid, $data) {
        $fiscal = $this->fiscalYearRepository->findOneByUuid($uuid);

        if (!$fiscal) {
            throw new ExceptionApi(
                'Ce exercice comptable est introuvable.',
                ['msg' => 'Ce exercice comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $fiscal);

        $this->add($fiscal, $data);

        $this->em->flush();

        return $fiscal;
    }


    public function delete(string $uuid) {
        $fiscal = $this->fiscalYearRepository->findOneByUuid($uuid);

        if (!$fiscal) {
            throw new ExceptionApi(
                'Ce exercice comptable est introuvable.',
                ['msg' => 'Ce exercice comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($fiscal->getIsDeletable() && $fiscal->getEtat() === EntityHelper::ETAT['ACTIF']) {
            $this->em->remove($fiscal);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                'Impossible de supprimer ce exercice comptable.',
                ['msg' => 'Impossible de supprimer ce exercice comptable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequirements($data, FiscalYear $fiscal = null) {

        if (!(isset($data->annee))) {
            throw new ExceptionApi(
                'L\'année est requise.',
                ['msg' => 'L\'année est requise.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->trustee))) {
            throw new ExceptionApi(
                'Le syndic lié a ce exercice comptable est requis.',
                ['msg' => 'Le syndic lié a ce exercice comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $trustee =  is_object($data->trustee) ? 
                $this->trusteeRepository->findOneByUuid($data->trustee->uuid) :
                $this->trusteeRepository->findOneByUuid($data->trustee)
        ;

        if (!$trustee) {
            throw new ExceptionApi(
                'Ce syndic est introuvable.',
                ['msg' => 'Ce syndic est introuvable.'],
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

    public function changeState(string $uuid) {
        $fiscal = $this->fiscalYearRepository->findOneByUuid($uuid);

        if (!$fiscal) {
            throw new ExceptionApi(
                'L\'exercice comptable est introuvable.',
                ['msg' => 'L\'exercice comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $currentState = $fiscal->getEtat();

        if ($currentState === EntityHelper::ETAT['ACTIF']) {
            $fiscal->setEtat(EntityHelper::ETAT['INACTIF']);
        } else {
            $fiscal->setEtat(EntityHelper::ETAT['ACTIF']);
        }

        $this->em->persist($fiscal);
        $this->em->flush();

        return $fiscal;
    }
}