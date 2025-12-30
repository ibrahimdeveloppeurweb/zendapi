<?php

namespace App\Manager\Accounting;

use App\Entity\Accounting\Operation;
use App\Entity\Admin\User;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Accounting\LogRepository;
use App\Repository\Accounting\OperationRepository;
use App\Repository\Admin\AgencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OperationManager {

    /** @var User */
    private $user;
    public $em;
    public $agencyRepository;
    private $operationRepository;
    private $accountRepository;
    private $logRepository;

    public function __construct(
        EntityManagerInterface $em,
        AgencyRepository $agencyRepository,
        TokenStorageInterface $tokenStorage,
        OperationRepository $operationRepository,
        AccountRepository $accountRepository,
        LogRepository $logRepository
    ) { 
        $this->em = $em;
        $this->agencyRepository = $agencyRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->operationRepository = $operationRepository;
        $this->accountRepository = $accountRepository;
        $this->logRepository = $logRepository;
    }

    public function create(Request $request, $data) {

    }

    public function add(Operation $operation, $data) { 

        $creditedAccount = null;
        $debitedAccount = null;
        $log = null;

        if (isset($data->creditedAccount) && $data->creditedAccount != null) {
            $creditedAccount = is_object($data->creditedAccount) ? 
                $this->accountRepository->findOneByUuid($data->creditedAccount->uuid) :
                $this->accountRepository->findOneByUuid($data->creditedAccount)
            ;
        }

        if (isset($data->debitedAccount) && $data->debitedAccount != null) {
            $debitedAccount = is_object($data->debitedAccount) ? 
                $this->accountRepository->findOneByUuid($data->debitedAccount->uuid) :
                $this->accountRepository->findOneByUuid($data->debitedAccount)
            ;
        }

        if (isset($data->log) && $data->log != null) {
            $log = is_object($data->log) ? 
                $this->logRepository->findOneByUuid($data->log->uuid) :
                $this->logRepository->findOneByUuid($data->log)
            ;
        }

        $operation
            ->setCreditedAccount($creditedAccount)
            ->setDebitedAccount($debitedAccount)
            ->setLog($log)
        ;
    }

    public function update(string $uuid, $data) {
        $operation = $this->operationRepository->findOneByUuid($uuid);

        if (!$operation) {
            throw new ExceptionApi(
                'Cette opération est introuvable.',
                ['msg' => 'Cette opération est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->add($operation, $data);

        $this->ventilatedOp($operation);

        $this->em->flush();

        return $operation;
    }


    public function delete(string $uuid) {
        $operation = $this->operationRepository->findOneByUuid($uuid);

        if (!$operation) {
            throw new ExceptionApi(
                'Cette opération est introuvable.',
                ['msg' => 'Cette opération est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function ventilatedOp(Operation $operation) {
        $linkedOp = null;

        $canBeValidated = false;

        $operations = $this->operationRepository->findByLibelle($operation->getLibelle());

        foreach ($operations as $op) {
            if ($op->getLibelle() == $operation->getLibelle() && $op->getUuid() !== $operation->getUuid()) {
                $linkedOp = $op;
            }
        }

        if ($operation && $linkedOp) {
            if ($operation->getLog()) {
                $canBeValidated = true;
            } else {
                $canBeValidated = false;
            }

            if ($linkedOp->getLog()) {
                $canBeValidated = true;
            } else {
                $canBeValidated = false;
            }

            if ($operation->getIsCredited()) {
                if ($operation->getCreditedAccount()) {
                    $canBeValidated = true;
                } else {
                    $canBeValidated = false;
                }

                // if ($operation->getAuxiliaryC()) {
                //     $canBeValidated = true;
                // } else {
                //     $canBeValidated = false;
                // }
            }

            if ($operation->getIsDebited()) {
                if ($operation->getDebitedAccount()) {
                    $canBeValidated = true;
                } else {
                    $canBeValidated = false;
                }

                // if ($operation->getAuxiliaryD()) {
                //     $canBeValidated = true;
                // } else {
                //     $canBeValidated = false;
                // }
            }

            if ($linkedOp->getIsCredited()) {
                if ($linkedOp->getCreditedAccount()) {
                    $canBeValidated = true;
                } else {
                    $canBeValidated = false;
                }

                // if ($linkedOp->getAuxiliaryC()) {
                //     $canBeValidated = true;
                // } else {
                //     $canBeValidated = false;
                // }
            }

            if ($linkedOp->getIsDebited()) {
                if ($linkedOp->getDebitedAccount()) {
                    $canBeValidated = true;
                } else {
                    $canBeValidated = false;
                }

                // if ($operation->getAuxiliaryD()) {
                //     $canBeValidated = true;
                // } else {
                //     $canBeValidated = false;
                // }
            }
            if ($canBeValidated) {
                if ($operation->getLog() === $linkedOp->getLog()) {
                    $operation->setIsVentilated(true);
                    $linkedOp->setIsVentilated(true);

                    $this->em->persist($operation);
                    $this->em->persist($linkedOp);
                } else {
                    throw new ExceptionApi(
                        'Impossible de ventiler une opération dans 2 journaux différents.',
                        ['msg' => 'Impossible de ventiler une opération dans 2 journaux différents.'],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }

    public function checkRequirements($data, Operation $operation = null) {

    }
}