<?php

namespace App\Controller\Budget;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Budget\TypeLoadManager;
use App\Repository\Budget\TypeLoadRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Budget\LoadCategoryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/budget/type/load")
 */
class TypeLoadController extends AbstractController
{
    private $typeLoadManager;
    private $budgetRepository;
    private $typeLoadRepository;
    private $trusteeRepository;
    private $loadCategoryRepository;
    public function __construct(
        TypeLoadManager $typeLoadManager,
        BudgetRepository $budgetRepository,
        TypeLoadRepository $typeLoadRepository,
        TrusteeRepository $trusteeRepository,
        LoadCategoryRepository $loadCategoryRepository
    ) {
        $this->typeLoadManager = $typeLoadManager;
        $this->budgetRepository = $budgetRepository;
        $this->typeLoadRepository = $typeLoadRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->loadCategoryRepository = $loadCategoryRepository;
    }

    /**
     * @Route("/", name="index_type_load", methods={"GET"}, 
     * options={"description"="Liste des Type de charge", "permission"="TYPELOAD:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $typeLoads = [];
        $spents = [];
        $trustee = null;
        try {
            $agency = AgencyHelper::agency($this->getUser());  
            $loadCategory = null;
            if (isset($data->category) && $data->category !== "null" && $data->category !== null && $data->category !== 'undefined') {
                $loadCategory = $this->loadCategoryRepository->findOneByUuid($data->category);               
            }
            if ($loadCategory) {
                $typeLoads = $this->typeLoadRepository->findBy(['loadCategory' => $loadCategory], ['id' => 'DESC']);
                return $this->json($typeLoads, 200, [], ['groups' => ['default', 'load-category']]);
            }
            //recuprer la liste budgétaire du syndic du buget actif
            if (isset($data->trustee) && $data->trustee !== "null" && $data->trustee !== null && $data->trustee !== 'undefined') {
                $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
            }
            if ($trustee) {                
                $anneeEx = $trustee->getCurrentMandate() ? $trustee->getCurrentMandate()->getAnneeEx() :null;
                $typeLoads = $this->typeLoadRepository->findLigneBudgetaire($trustee, $agency, $anneeEx);
                return $this->json($typeLoads, 200, [], ['groups' => ['default', 'load']]);
            }
         
            $typeLoads = $this->typeLoadRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['load','default']]);
        }
        return $this->json($typeLoads, 200, [], ['groups' => ['loadT','default']]);          
    }

    /**
     * @Route("/show", name="show_type_load", methods={"GET"},
     * options={"description"="Details d'un type de charge", "permission"="TYPELOAD:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $typeLoad = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $typeLoad = $this->typeLoadRepository->findOneByUuid($data->uuid);
            }
            $response = (new JsonHelper($typeLoad, null, 'success', 201, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load','default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['load','default']]);
        }
        return $this->json($typeLoad, 200, [], ['groups' => ['load','default']]);
    }

    /**
     * @Route("/new", name="new_type_load", methods={"POST"}, 
     * options={"description"="Ajouter un type de charge", "permission"="TYPELOAD:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $typeLoad = $this->typeLoadManager->create($content, $agency);
            $response = (new JsonHelper($typeLoad, 'Le type de charge a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['load','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['load','default']]);
    }

    /**
     * @Route("/{typeLoad}/edit", name="edit_type_load", methods={"POST"},
     * options={"description"="Modifier un type de charge", "permission"="TYPELOAD:EDIT"})
     */
    public function edit(Request $request, $typeLoad)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());  
            $typeLoad = $this->typeLoadManager->update($data, $typeLoad, $agency);
            $response = (new JsonHelper($typeLoad, 'Le type de charge ' . $typeLoad->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load','default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load','default']]);
        }

    }

    /**
     * @Route("/{typeLoad}/delete", name="delete_type_load", methods={"DELETE"},
     * options={"description"="Supprimer un type de charge", "permission"="TYPELOAD:DELETE"})
     */
    public function delete($typeLoad)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $typeLoad = $this->typeLoadManager->delete($typeLoad, $agency);
            $response = (new JsonHelper(null, 'Le type de charge ' . $typeLoad . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load','default']]);
        }
        return $this->json($response, 200, []);
    }
}
