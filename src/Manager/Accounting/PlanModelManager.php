<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\PlanModel;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\PlanModelRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\CountryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PlanModelManager {

    /** @var User */
    private $user;
    public $em;
    public $countryRepository;
    public $accountingPlanModelRepository;
    public $agencyRepository;

    public function __construct(
        EntityManagerInterface $em,
        CountryRepository $countryRepository,
        PlanModelRepository $accountingPlanModelRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage
    ) {
        $this->em = $em;
        $this->countryRepository = $countryRepository;
        $this->accountingPlanModelRepository = $accountingPlanModelRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create(Request $request, $data) {
        $this->checkRequirements($data);
        $model = new PlanModel();
        $this->add($model, $data);
        $this->em->flush();

        return $model;
    }

    public function add(PlanModel $model, $data) {

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();


        $pays = is_object($data->pays) ? 
            $this->countryRepository->findOneByUuid($data->pays->uuid) :
            $this->countryRepository->findOneByUuid($data->pays)
    ;

        $model->setLibelle($data->libelle)
        ->setModelP($data->modelP)
        ->setAgency($agency)
        ->setPays($pays)
        ->setEtat(isset($data->etat) ? EntityHelper::ETAT[$data->etat] : EntityHelper::ETAT['INACTIF'])
        ;

        // foreach ($data->pays as $p) {
        //     $pays = is_object($p) ? 
        //             $this->countryRepository->findOneByUuid($p->uuid) :
        //             $this->countryRepository->findOneByUuid($p)
        //     ;
        //     $model->addPays($pays);
        // } 

        $this->em->persist($model);
    }

    public function update(string $uuid, $data) {
        $model = $this->accountingPlanModelRepository->findOneByUuid($uuid);

        if (!$model) {
            throw new ExceptionApi(
                'Le modèle du plan comptable est introuvable.',
                ['msg' => 'Le modèle du plan comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $model);
        $this->add($model, $data);
        $this->em->flush();

        return $model;
    }

    public function delete(string $uuid) {
        $model = $this->accountingPlanModelRepository->findOneByUuid($uuid);

        if (!$model) {
            throw new ExceptionApi(
                'Le modèle du plan comptable est introuvable.',
                ['msg' => 'Le modèle du plan comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($model->getIsDeletable() && $model->getEtat() === EntityHelper::ETAT['INACTIF']) {
            $this->em->remove($model);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                'Impossible de supprimer ce modèle de plan comptable.',
                ['msg' => 'Impossible de supprimer ce modèle de plan comptable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequirements($data, PlanModel $model = null) {

        if (!(isset($data->libelle))) {
            throw new ExceptionApi(
                'Le libéllé est requis.',
                ['msg' => 'Le libéllé est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!(isset($data->modelP))) {
            throw new ExceptionApi(
                'Le modèle de plan de compte est requis.',
                ['msg' => 'Le modèle de plan de compte est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        // if (!(isset($data->pays))) {
        //     throw new ExceptionApi(
        //         'Le(s) pays lié(s) a ce modèle de plan compte est/sont requis.',
        //         ['msg' => 'Le(s) pays lié(s) a ce modèle de plan compte est/sont requis.'],
        //         Response::HTTP_UNPROCESSABLE_ENTITY
        //     );
        // }

        // foreach ($data->pays as $p) {
        //     $pays =  is_object($p) ? 
        //             $this->countryRepository->findOneByUuid($p->uuid) :
        //             $this->countryRepository->findOneByUuid($p)
        //     ;

        //     if (!$pays) {
        //         throw new ExceptionApi(
        //             'Ce pays est introuvable.',
        //             ['msg' => 'Ce pays est introuvable.'],
        //             Response::HTTP_UNPROCESSABLE_ENTITY
        //         );
        //     }
        // }

        if (!(isset($data->pays))) {
            throw new ExceptionApi(
                'Le pays lié a ce modèle de plan compte est requis.',
                ['msg' => 'Le pays lié a ce modèle de plan compte est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if (!$data->pays) {
            throw new ExceptionApi(
                'Le pays est introuvable.',
                ['msg' => 'Le pays est introuvable.'],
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
        $model = $this->accountingPlanModelRepository->findOneByUuid($uuid);

        if (!$model) {
            throw new ExceptionApi(
                'Le modèle du plan comptable est introuvable.',
                ['msg' => 'Le modèle du plan comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $currentState = $model->getEtat();

        if ($currentState === EntityHelper::ETAT['ACTIF']) {
            $model->setEtat(EntityHelper::ETAT['INACTIF']);
        } else {
            $model->setEtat(EntityHelper::ETAT['ACTIF']);
        }

        $this->em->persist($model);
        $this->em->flush();

        return $model;
    }
}