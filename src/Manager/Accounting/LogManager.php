<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\Log;
use App\Entity\Accounting\LogNature;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\LogNatureRepository;
use App\Repository\Accounting\LogRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class LogManager {

    /** @var User */
    private $user;
    public $em;
    public $accoutingLogNatureRepository;
    public $accountingLogRepository;
    public $agencyRepository;
    public $trusteeRepository;

    public function __construct(
        EntityManagerInterface $em,
        LogNatureRepository $accoutingLogNatureRepository,
        LogRepository $accountingLogRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage,
        TrusteeRepository $trusteeRepository
    ) {
        $this->em = $em;
        $this->accoutingLogNatureRepository = $accoutingLogNatureRepository;
        $this->accountingLogRepository = $accountingLogRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->trusteeRepository = $trusteeRepository;
    }

    public function create(Request $request, $data) {
        $this->checkRequirements($data);
        $log = new Log();
        $this->add($log, $data);
        $this->em->flush();

        return $log;
    }

    public function add(Log $log, $data) {

        if (Uuid::isValid($data->nature)) {
            $nature = is_object($data->nature) ?
                      $this->accoutingLogNatureRepository->findOneByUuid($data->nature->uuid) :
                      $this->accoutingLogNatureRepository->findOneByUuid($data->nature);
        } else {
            $nature = $this->accoutingLogNatureRepository->findOneByLibelle($data->nature);
        }

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();

        $trustee = is_object($data->trustee) ? 
                    $this->trusteeRepository->findOneByUuid($data->trustee->uuid) :
                    $this->trusteeRepository->findOneByUuid($data->trustee);

        $log->setLibelle($data->libelle)
        ->setNature($nature)
        ->setAgency($agency)
        ->setCode($data->code)
        ->setEtat(isset($data->etat) ? EntityHelper::ETAT[$data->etat] : EntityHelper::ETAT['INACTIF'])
        ->setTrustee($trustee)
        ;

        $this->em->persist($log);
    }

    public function update(string $uuid, $data) {
        $log = $this->accountingLogRepository->findOneByUuid($uuid);
        if (!$log) {
            throw new ExceptionApi(
                'Le journal comptable est introuvable.',
                ['msg' => 'Le journal comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $log);
        $this->add($log, $data);
        $this->em->flush();

        return $log;
    }

    public function delete(string $uuid) {
        $log = $this->accountingLogRepository->findOneByUuid($uuid);
        if (!$log) {
            throw new ExceptionApi(
                'Le journal comptable est introuvable.',
                ['msg' => 'Le journal comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($log->getIsDeletable() && $log->getEtat() === EntityHelper::ETAT['INACTIF']) {
            $this->em->remove($log);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                'Impossible de supprimer ce journal comptable.',
                ['msg' => 'Impossible de supprimer ce journal comptable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequirements($data, Log $log = null) {

        if (!(isset($data->code))) {
            throw new ExceptionApi(
                'Le code du journal comptable est requis.',
                ['msg' => 'Le code du journal comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->libelle))) {
            throw new ExceptionApi(
                'Le libéllé du journal comptable est requis.',
                ['msg' => 'Le libéllé du journal comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->nature))) {
            throw new ExceptionApi(
                'La nature du journal comptable est requise.',
                ['msg' => 'La nature du journal comptable est requise.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (Uuid::isValid($data->nature)) {
            $nature = is_object($data->nature) ?
                      $this->accoutingLogNatureRepository->findOneByUuid($data->nature->uuid) :
                      $this->accoutingLogNatureRepository->findOneByUuid($data->nature);
        }  else {
            $natureAlreadyExists = $this->accoutingLogNatureRepository->findOneByLibelle($data->nature);
            if ($natureAlreadyExists) {
                $nature = $natureAlreadyExists;
            } else {
                $nature =  new LogNature();
                $nature->setLibelle($data->nature)
                    ->setCode(strtoupper(substr($data->nature, 0, 2)))
                    ->setAgency($this->user->getAgency())
                ;

                $this->em->persist($nature);
                $this->em->flush();
            }
        }
    
        if (!$nature) {
            throw new ExceptionApi(
                'La nature du journal comptable est introuvable.',
                ['msg' => 'La nature du journal comptable est introuvable.'],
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

        if (!(isset($data->trustee))) {
            throw new ExceptionApi(
                'Le syndic est requis.',
                ['msg' => 'Le syndic est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $trustee = is_object($data->trustee) ?
                  $this->trusteeRepository->findOneByUuid($data->trustee->uuid) :
                  $this->trusteeRepository->findOneByUuid($data->trustee);

        if (!$trustee) {
            throw new ExceptionApi(
                'Le syndic est introuvable.',
                ['msg' => 'Le syndic est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } 
    }

    public function changeState(string $uuid) {
        $log = $this->accountingLogRepository->findOneByUuid($uuid);

        if (!$log) {
            throw new ExceptionApi(
                'Le compte TVA est introuvable.',
                ['msg' => 'Le compte TVA est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $currentState = $log->getEtat();

        if ($currentState === EntityHelper::ETAT['ACTIF']) {
            $log->setEtat(EntityHelper::ETAT['INACTIF']);
        } else {
            $log->setEtat(EntityHelper::ETAT['ACTIF']);
        }

        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }
}