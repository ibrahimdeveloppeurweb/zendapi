<?php

namespace App\Controller\Budget;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Repository\Trustee\TrusteeRepository;
use App\Manager\Budget\BudgetManager;
use App\Repository\Budget\BudgetRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/budget")
 */
class BudgetController extends AbstractController
{
    private $budgetManager;
    private $budgetRepository;
    private $trusteeRepository;

    public function __construct(
        BudgetManager $budgetManager,
        TrusteeRepository $trusteeRepository,
        BudgetRepository $budgetRepository
    ) {
        $this->budgetManager = $budgetManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->budgetRepository = $budgetRepository;
    }

    /**
     * @Route("/", name="index_budget", methods={"GET"}, 
     * options={"description"="Liste des budgets", "permission"="BUDGET:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $budgets = [];
        $trustee = null;
        $budget = null;

        try {
            if (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) {
                $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
            }

            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $budget = $this->budgetRepository->findOneByUuid($data->uuid);
            }
            // pour letat financier
            if (isset($data->type) && $data->type === "ETAT_BUDGETAIRE") {
                $budgets = $this->budgetRepository->findEtatBugetaire($budget, $data);
                return $this->json($budgets, 200, [], ['groups' => ['default', 'budget']]);
            }

            // pour letat financier
            if (isset($data->type) && $data->type === "ETAT_FINANCIER") {
                $budgets = $this->budgetRepository->findEtatFinancier($budget, $data);
                return $this->json($budgets, 200, [], ['groups' => ['default', 'budget']]);
            }  

            if ($trustee) {
                $budgets = $this->budgetRepository->findBy(['trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($budgets, 200, [], ['groups' => ['budget', 'default']]);
            }

            $budgets = $this->budgetRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($budgets, 200, [], ['groups' => ['budget', 'default']]);
    }

    /**
     * @Route("/show", name="show_budget", methods={"GET"},
     * options={"description"="Details d'un budget", "permission"="BUDGET:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $budget = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $budget = $this->budgetRepository->findOneByUuid($data->uuid);
            }
     
            $response = (new JsonHelper($budget, null, 'success', 201, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['budget', 'default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($budget, 200, [], ['groups' => ['budget', 'default']]);
    }

    /**
     * @Route("/new", name="new_budget", methods={"POST"}, 
     * options={"description"="Ajouter un budget", "permission"="BUDGET:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $budget = $this->budgetManager->create($content, $agency);
            $response = (new JsonHelper($budget, 'Le budget  du syndic ' . $budget->getTrustee()->getNom() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['budget', 'default']]);
    }

    /**
     * @Route("/elaborated", name="elaborated_budget", methods={"POST"}, 
     * options={"description"="Elaborer un budget", "permission"="BUDGET:ELABORATED"})
     */
    public function elaborated(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $budget = $this->budgetManager->elaborated($content, $agency);
            $response = (new JsonHelper($budget, 'Le budget  du syndic a été enregistré avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['budget', 'default']]);
    }


    /**
     * @Route("/validate", name="validate_budget", methods={"POST"}, 
     * options={"description"="Valider un budget", "permission"="BUDGET:VALIDATE"})
     */
    public function validate(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $budget = $this->budgetManager->validate($content, $agency);
            $response = (new JsonHelper($budget, 'Le budget  du syndic a été validé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['budget', 'default']]);
    }

     /**
     * @Route("/cloture", name="cloture_budget", methods={"POST"}, 
     * options={"description"="Cloturer un budget", "permission"="BUDGET:CLOTURE"})
     */
    public function cloture(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $budget = $this->budgetManager->cloture($content, $agency);
            $response = (new JsonHelper($budget, 'Le budget  du syndic a été cloturé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['budget', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['budget', 'default']]);
    }

    /**
     * @Route("/{budget}/edit", name="edit_budget", methods={"POST"},
     * options={"description"="Modifier un budget", "permission"="BUDGET:EDIT"})
     */
    public function edit(Request $request, $budget)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $budget = $this->budgetManager->update($data, $budget, $agency);
            $response = (new JsonHelper($budget, 'Le budget  du Syndic ' . $budget->getTrustee()->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['budget', 'default', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['budget', 'default', 'file', 'folder']]);
        }
    }

    /**
     * @Route("/{budget}/delete", name="delete_budget", methods={"DELETE"},
     * options={"description"="Supprimer un budget", "permission"="BUDGET:DELETE"})
     */
    public function delete($budget)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $budget = $this->budgetManager->delete($budget, $agency);
            $response = (new JsonHelper(null, 'Le budget' . $budget . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['budget', 'default', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
