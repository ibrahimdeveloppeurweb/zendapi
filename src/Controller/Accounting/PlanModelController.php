<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\PlanModelManager;
use App\Repository\Accounting\PlanModelRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\CountryRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/plan/model")
 */
class PlanModelController extends AbstractController {

    public $accountingPlanModelRepository;
    public $countryRepository;
    public $accountingPlanModelManager;
    public $agencyRepository;

    public function __construct(
        PlanModelRepository $accountingPlanModelRepository,
        CountryRepository $countryRepository,
        PlanModelManager $accountingPlanModelManager,
        AgencyRepository $agencyRepository
    ) {
        $this->accountingPlanModelRepository = $accountingPlanModelRepository;
        $this->countryRepository = $countryRepository;
        $this->accountingPlanModelManager = $accountingPlanModelManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_accounting_plan_model", methods={"GET"}, 
     * options={"description"="Liste des modèle de plans comptables", "permission"="ACCOUNTING:PLAN:MODEL:LIST"})
     */
    public function index(Request $request)
    {
        $models = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $pays = null;
            $agency = null;
            if (isset($data->pays) && TypeVariable::is_not_null($data->pays)) {
                $pays = $this->countryRepository->findOneByUuid($data->pays);
            }
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($pays){
                $models = $this->accountingPlanModelRepository->findBy(['pays' => $pays], ['id' => 'DESC'], 10);
                return $this->json($models, 200, [], ['groups' => ['planModel']]);
            }
            if($agency){
                $models = $this->accountingPlanModelRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($models, 200, [], ['groups' => ['planModel']]);
            }
            if($pays && $agency){
                $models = $this->accountingPlanModelRepository->findBy(['pays' => $pays, 'agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($models, 200, [], ['groups' => ['planModel']]);
            }
            $models = $this->accountingPlanModelRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($models, 200, [], ['groups' => ['planModel']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['planModel']]);
        }
        return $this->json($models, 200, [], ['groups' => ['planModel']]);
    }

    /**
     * @Route("/new", name="new_accounting_plan_model", methods={"POST"}, 
     * options={"description"="Ajouter un modèle de plan comptable", "permission"="ACCOUNTING:PLAN:MODEL:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $model = $this->accountingPlanModelManager->create($request, $data);
            $response = (new JsonHelper($model, 'Le modèle de plan comptable a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['planModel', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['planModel', 'file', 'folder']]);
    }


    /**
     * @Route("/{model}/edit", name="edit_accounting_plan_model", methods={"POST"}, 
     * options={"description"="Mettre à jour un modèle de plan comptable", "permission"="ACCOUNTING:PLAN:MODEL:EDIT"})
     */
    public function edit(Request $request, $model)
    {
        try {
            $data = \json_decode($request->getContent());
            $model = $this->accountingPlanModelManager->update($model, $data);
            $response = (new JsonHelper($model, 'Le modèle de plan comptable été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['planModel']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['planModel']]);
    }

    /**
     * @Route("/{model}/delete", name="delete_accounting_plan_model", methods={"DELETE"},
     * options={"description"="Supprimer un modèle de plan comptable", "permission"="ACCOUNTING:PLAN:MODEL:DELETE"})
     */
    public function delete($model)
    {
        try {
            $model = $this->accountingPlanModelManager->delete($model);
            $response = (new JsonHelper(null, 'Le modèle de plan comptable a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['planModel', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['planModel', 'file', 'folder']]);
    }

    /**
     * @Route("/{model}/state", name="change_state_accounting_plan_model", methods={"GET"},
     * options={"description"="Changer l'état d'un modèle de plan comptable", "permission"="ACCOUNTING:PLAN:MODEL:STATE"})
     */
    public function state($model)
    {
        try {
            $model = $this->accountingPlanModelManager->changeState($model);
            $response = (new JsonHelper($model, 'L\'état du modèle de plan comptable a été mis à jour avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['planModel', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['planModel', 'file', 'folder']]);
    }
}