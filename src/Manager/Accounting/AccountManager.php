<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\Account;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Accounting\PlanModelRepository;
use App\Repository\Admin\AgencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AccountManager {

    /** @var User */
    private $user;
    public $em;
    public $accountRepository;
    public $accountingSettingRepository;
    public $agencyRepository;
    public $planModelRepository;

    public function __construct(
        EntityManagerInterface $em,
        AccountRepository $accountRepository,
        AccountingSettingRepository $accountingSettingRepository,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage,
        PlanModelRepository $planModelRepository
    ) {
        $this->em = $em;
        $this->accountRepository = $accountRepository;
        $this->accountingSettingRepository = $accountingSettingRepository;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->planModelRepository = $planModelRepository;
    }

    public function create(Request $request, $data) {
        $this->checkRequirements($data);
        $account =  new Account();
        $this->add($account, $data);
        $this->em->flush();

        return $account;
    }

    public function add(Account $account, $data) {

        $model = is_object($data->model) ?
                  $this->planModelRepository->findOneByUuid($data->model->uuid) :
                  $this->planModelRepository->findOneByUuid($data->model);

        // $agency = is_object($data->agency) ?
        //             $this->agencyRepository->findOneByUuid($data->agency->uuid) :
        //             $this->agencyRepository->findOneByUuid($data->agency);

        $agency = $this->user->getAgency();

        $numero = $this->genererNumero($agency, $data->numero);

        $account->setNumero($numero)
        ->setBaseNumero($data->numero)
        ->setLibelle($data->libelle)
        ->setLibelleCourt(isset($data->libelleCourt) ? $data->libelleCourt : null)
        ->setModel($model)
        ->setAgency($agency)
        ;

        if (isset($data->classeParent) && $data->classeParent !== null) {
            $parent = is_object($data->classeParent) ? 
                        $this->accountRepository->findOneByUuid($data->classeParent->uuid) :
                        $this->accountRepository->findOneByUuid($data->classeParent)
            ;
            
            if ($parent) {
                $parent->addSousClasse($account);
                $this->em->persist($parent);
            }
        }

        $this->em->persist($account);
    }

    public function update(string $uuid, $data) {
        $account = $this->accountRepository->findOneByUuid($uuid);

        if (!$account) {
            throw new ExceptionApi(
                'Le compte comptable est introuvable.',
                ['msg' => 'Le compte comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->checkRequirements($data, $account);
        $this->add($account, $data);
        $this->em->flush();

        return $account;
    }

    public function delete(string $uuid) {
        $account = $this->accountRepository->findOneByUuid($uuid);

        if (!$account) {
            throw new ExceptionApi(
                'Le compte comptable est introuvable.',
                ['msg' => 'Le compte comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($account->getIsDeletable() && $account->getEtat() === EntityHelper::ETAT['INACTIF']) {
            $this->em->remove($account);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                'Impossible de supprimer ce compte comptable.',
                ['msg' => 'Impossible de supprimer ce compte comptable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function changeState(string $uuid) {
        $account = $this->accountRepository->findOneByUuid($uuid);

        if (!$account) {
            throw new ExceptionApi(
                'Le compte comptable est introuvable.',
                ['msg' => 'Le compte comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $currentState = $account->getEtat();

        if ($currentState === EntityHelper::ETAT['ACTIF']) {
            $account->setEtat(EntityHelper::ETAT['INACTIF']);
        } else {
            $account->setEtat(EntityHelper::ETAT['ACTIF']);
        }

        $this->em->persist($account);
        $this->em->flush();

        return $account;
    }

    public function addPaddingToCode(string $code, int $maxLength = 6): string {
        $codeLength = strlen($code);
        if ($codeLength >= $maxLength) {
            return $code; // code is already at or above the desired length
        }

        $paddingLength = $maxLength - $codeLength;
        $padding = str_repeat('0', $paddingLength); // add '0' padding

        return $code . $padding;
    }

    public function genererNumero(Agency $agency, $numero) {

        $accountingSetting = $this->accountingSettingRepository->findByAgency($agency);

        $settings =  (count($accountingSetting) > 0) ? $accountingSetting[0] : null;

        $accountLength = $settings ? $settings->getGeneralAccountLength() : 6;

        return $numero = $this->addPaddingToCode($numero, $accountLength);
    }

    public function import($entries) {
        $accounts = [];      
        $agency = AgencyHelper::agency($this->user);
        if (!$agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ["msg" => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } 
        $currentModel =  $this->planModelRepository->findCurrentModel();
        if (!$currentModel) {
            throw new ExceptionApi(
                "Aucun modèle de plan comptable trouvé ou actif.",
                ["msg" => "Aucun modèle de plan comptable trouvé ou actif."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($entries && count($entries) > 0) {
            foreach ($entries  as $entry) {
                $numero =  $this->genererNumero($agency, $entry->numero);
                $account = $this->accountRepository->findOneBy([
                    'numero' => $numero,
                    'model' => $currentModel
                ]) ? $this->accountRepository->findOneBy([
                    'numero' => $numero,
                    'model' => $currentModel
                ]) : new Account();

                $account->setAgency($agency)
                ->setModel($currentModel)
                ->setBaseNumero($entry->numero)
                ->setNumero($numero)
                ->setLibelle($entry->libelle)
                ->setLibelleCourt(isset($entry->libelle_court) ? $entry->libelle_court : null)
                ->setEtat(EntityHelper::ETAT['ACTIF'])
                ;

                $this->em->persist($account);

                $accounts[] = $account;
            }

            $accounts = $this->parenting($entries, $currentModel);

            $this->em->flush();
        }

        return $accounts;
    }

    public function parenting($entries, $currentModel) {
        foreach ($entries as $entry) {
            if (isset($entry->parent) && $entry->parent !== null) {
                $fils = $this->accountRepository->findOneBy([
                    'baseNumero' => $entry->numero,
                    'model' => $currentModel
                ]);

                $parent = $this->accountRepository->findOneBy([
                    'baseNumero' => $entry->parent,
                    'model' => $currentModel
                ]);

                if ($fils && $parent) {
                    $parent->addSousClasse($fils);
                    $this->em->persist($parent);
                    $this->em->persist($fils);
                }
            }
        }
    }

    public function checkRequirements($data, Account $account = null) {

        if (!(isset($data->model))) {
            throw new ExceptionApi(
                'Le modèle de plan comptable est requis.',
                ['msg' => 'Le modèle de plan comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $model = is_object($data->model) ?
                  $this->planModelRepository->findOneByUuid($data->model->uuid) :
                  $this->planModelRepository->findOneByUuid($data->model);

        if (!$model) {
            throw new ExceptionApi(
                'Le modèle de plan comptable est introuvable.',
                ['msg' => 'Le modèle de plan comptable est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } 

        if (!(isset($data->numero))) {
            throw new ExceptionApi(
                'Le numéro du compte comptable est requis.',
                ['msg' => 'Le numéro du compte comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $exists = $this->accountRepository->findOneBy([
            'numero' => $data->numero,
            'model' => $model
        ]);

        if (!$account && $exists && $exists->getNumero() === $data->numero) {
            throw new ExceptionApi(
                'Un compte comptable existe déjà avec ce numéro.',
                ['msg' => 'Un compte comptable existe déjà avec ce numéro.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } 

        if (!(isset($data->libelle))) {
            throw new ExceptionApi(
                'Le libéllé du compte comptable est requis.',
                ['msg' => 'Le libéllé du compte comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $exists = $this->accountRepository->findOneByLibelle($data->libelle);

        if (!$account && $exists && $exists->getLibelle() === $data->libelle) {
            throw new ExceptionApi(
                'Un compte comptable existe déjà avec ce libéllé.',
                ['msg' => 'Un compte comptable existe déjà avec ce libéllé.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } 

        if (!(isset($data->model))) {
            throw new ExceptionApi(
                'Le modèle de plan comptable est requis.',
                ['msg' => 'Le modèle de plan comptable est requis.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $model = is_object($data->model) ?
                  $this->planModelRepository->findOneByUuid($data->model->uuid) :
                  $this->planModelRepository->findOneByUuid($data->model);

        if (!$model) {
            throw new ExceptionApi(
                'Le modèle de plan comptable est introuvable.',
                ['msg' => 'Le modèle de plan comptable est introuvable.'],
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