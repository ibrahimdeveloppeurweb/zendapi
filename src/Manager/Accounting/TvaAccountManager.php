<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\TvaAccount;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\TvaAccountRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\CountryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TvaAccountManager {

    /** @var User */
    private $user;
    public $em;
    public $tvaAccountrepository;
    public $countryRepository;
    public $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        TvaAccountRepository $tvaAccountrepository,
        CountryRepository $countryRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage
    ) { 
        $this->em = $em;
        $this->tvaAccountrepository = $tvaAccountrepository;
        $this->countryRepository = $countryRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(Request $request, $data) {

        $this->checkRequirements($data);
        $tva = new TvaAccount();
        $this->add($tva, $data);

        $this->em->flush();

        return $tva;
    }

    public function add(TvaAccount $tva, $data) { 

        $pays = is_object($data->pays) ? 
                $this->countryRepository->findOneByUuid($data->pays->uuid) :
                $this->countryRepository->findOneByUuid($data->pays)
        ;

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();

        $tva->setTaux($data->taux)
        ->setPays($pays)
        ->setEtat(EntityHelper::ETAT['INACTIF'])
        ->setAgency($agency)
        ->setLibelle($data->libelle)
        ;

        $this->em->persist($tva);
    }

    public function update(string $uuid, $data) {
        $tva = $this->tvaAccountrepository->findOneByUuid($uuid);

        if (!$tva) {
            throw new ExceptionApi(
                'Ce compte TVA est introuvable.',
                ['msg' => 'Ce compte TVA est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $tva);

        $this->add($tva, $data);

        $this->em->flush();

        return $tva;
    }


    public function delete(string $uuid) {
        $tva = $this->tvaAccountrepository->findOneByUuid($uuid);

        if (!$tva) {
            throw new ExceptionApi(
                'Ce compte TVA est introuvable.',
                ['msg' => 'Ce compte TVA est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($tva->getIsDeletable() && $tva->getEtat() === EntityHelper::ETAT['ACTIF']) {
            $this->em->remove($tva);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                'Impossible de supprimer ce compte TVA.',
                ['msg' => 'Impossible de supprimer ce compte TVA.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequirements($data, TvaAccount $tva = null) {

        if (!(isset($data->libelle))) {
            throw new ExceptionApi(
                'Le libéllé est requis.',
                ['msg' => 'Le libéllé est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->taux))) {
            throw new ExceptionApi(
                'Le taux est requis.',
                ['msg' => 'Le taux est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->pays))) {
            throw new ExceptionApi(
                'Le pays lié a ce compte TVA est requis.',
                ['msg' => 'Le pays lié a ce compte TVA est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $pays =  is_object($data->pays) ? 
                $this->countryRepository->findOneByUuid($data->pays->uuid) :
                $this->countryRepository->findOneByUuid($data->pays)
        ;

        if (!$pays) {
            throw new ExceptionApi(
                'Ce pays est introuvable.',
                ['msg' => 'Ce pays est introuvable.'],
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
        $tva = $this->tvaAccountrepository->findOneByUuid($uuid);

        if (!$tva) {
            throw new ExceptionApi(
                'Le compte TVA est introuvable.',
                ['msg' => 'Le compte TVA est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $currentState = $tva->getEtat();

        if ($currentState === EntityHelper::ETAT['ACTIF']) {
            $tva->setEtat(EntityHelper::ETAT['INACTIF']);
        } else {
            $tva->setEtat(EntityHelper::ETAT['ACTIF']);
        }

        $this->em->persist($tva);
        $this->em->flush();

        return $tva;
    }
}