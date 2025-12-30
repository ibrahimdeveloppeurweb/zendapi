<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\AccountManager;
use App\Repository\Accounting\AccountRepository;
use App\Repository\Accounting\PlanModelRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/account")
 */
class AccountController extends AbstractController {

    public $accountRepository;
    public $accountingPlanRepository;
    public $accountManager;
    public $agencyRepository;
    public $planModelRepository;

    public function __construct(
        AccountRepository $accountRepository,
        AccountManager $accountManager,
        AgencyRepository $agencyRepository,
        PlanModelRepository $planModelRepository
    ) {
        $this->accountRepository = $accountRepository;
        $this->accountManager = $accountManager;
        $this->agencyRepository = $agencyRepository;
        $this->planModelRepository = $planModelRepository;
    }

    /**
     * @Route("/", name="index_account", methods={"GET"}, 
     * options={"description"="Liste des comptes comptables", "permission"="ACCOUNTING:ACCOUNT:LIST"})
     */
    public function index(Request $request)
    {
        $accounts = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $model = null;
            $agency = null;
            $all = false;
            if (isset($data->model) && TypeVariable::is_not_null($data->model)) {
                $model = $this->planModelRepository->findOneByUuid($data->model);
            }
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if (isset($data->all) && TypeVariable::is_not_null($data->all)) {
                $all = $data->all;
            }
            if($model){
                $accounts = $this->accountRepository->findBy(['model' => $model], ['numero' => 'ASC'], ($all ? null : 10));
                return $this->json($accounts, 200, [], ['groups' => ['account']]);
            }
            if($agency){
                $accounts = $this->accountRepository->findBy(['agency' => $agency], ['numero' => 'ASC'], ($all ? null : 10));
                return $this->json($accounts, 200, [], ['groups' => ['account']]);
            }
            if($model && $agency){
                $accounts = $this->accountRepository->findBy(['model' => $model, 'agency' => $agency], ['numero' => 'ASC'], ($all ? null : 10));
                return $this->json($accounts, 200, [], ['groups' => ['account']]);
            }
            $accounts = $this->accountRepository->findBy([], ['numero' => 'ASC'], ($all ? null : 10));
            return $this->json($accounts, 200, [], ['groups' => ['account']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account']]);
        }
        return $this->json($accounts, 200, [], ['groups' => ['account']]);
    }

    /**
     * @Route("/{uuid}/show", name="show_account", methods={"GET"},
     * options={"description"="Détails d'un compte comptable", "permission"="ACCOUNTING:ACCOUNT:SHOW"})
     */
    public function show($uuid)
    {
        $account = null;
        try {
            $account = $this->accountRepository->findOneByUuid($uuid);    
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account']]);
        }
        return $this->json($account, 200, [], ['groups' => ['account']]);
    }

    /**
     * @Route("/new", name="new_account", methods={"POST"}, 
     * options={"description"="Ajouter un compte comptable", "permission"="ACCOUNTING:ACCOUNT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $account = $this->accountManager->create($request, $data);
            $response = (new JsonHelper($account, 'Le compte comptable a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['account', 'file', 'folder']]);
    }


    /**
     * @Route("/{account}/edit", name="edit_account", methods={"POST"}, 
     * options={"description"="Mettre à jour un compte comptable", "permission"="ACCOUNTING:ACCOUNT:EDIT"})
     */
    public function edit(Request $request, $account)
    {
        try {
            $data = \json_decode($request->getContent());
            $account = $this->accountManager->update($account, $data);
            $response = (new JsonHelper($account, 'Le compte comptable été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['account']]);
    }

    /**
     * @Route("/{account}/delete", name="delete_account", methods={"DELETE"},
     * options={"description"="Supprimer un compte comptable", "permission"="ACCOUNTING:ACCOUNT:DELETE"})
     */
    public function delete($account)
    {
        try {
            $account = $this->accountManager->delete($account);
            $response = (new JsonHelper(null, 'Le compte comptable a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['account', 'file', 'folder']]);
    }

    /**
     * @Route("/{account}/state", name="change_state_account", methods={"GET"},
     * options={"description"="Changer l'état d'un compte comptable", "permission"="ACCOUNTING:ACCOUNT:STATE"})
     */
    public function state($account)
    {
        try {
            $account = $this->accountManager->changeState($account);
            $response = (new JsonHelper($account, 'L\'état du compte comptable a été mis à jour avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['account', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['account', 'file', 'folder']]);
    }
}