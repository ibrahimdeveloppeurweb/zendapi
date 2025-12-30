<?php

namespace App\Controller\Budget;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Budget\LoadCategoryManager;
use App\Repository\Budget\LoadCategoryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/budget/load/category")
 */
class LoadCategoryController extends AbstractController
{
    private $loadCategoryManager;
    private $loadCategoryRepository;
    public function __construct(
        LoadCategoryManager $loadCategoryManager,
        LoadCategoryRepository $loadCategoryRepository
    ) {
        $this->loadCategoryManager = $loadCategoryManager;
        $this->loadCategoryRepository = $loadCategoryRepository;
    }

    /**
     * @Route("/", name="index_load-category", methods={"GET"}, 
     * options={"description"="Liste des catégories de charge", "permission"="lOAD:CATEGORY:LIST"})
     */
    public function index(): Response
    {
        $loadCategorys = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());  
            $loadCategorys = $this->loadCategoryRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 20);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['load-category', 'default']]);
        }
        return $this->json($loadCategorys, 200, [], ['groups' => ['load-category', 'default']]);          
    }

    /**
     * @Route("/show", name="show_load-category", methods={"GET"},
     * options={"description"="Details d'une categorie de charge", "permission"="lOAD:CATEGORY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $loadCategory = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $loadCategory = $this->loadCategoryRepository->findOneByUuid($data->uuid);
            }
            $response = (new JsonHelper($loadCategory, null, 'success', 201, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load-category','default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['load-category','default']]);
        }
        return $this->json($loadCategory, 200, [], ['groups' => ['load-category','default']]);
    }

    /**
     * @Route("/new", name="new_load-category", methods={"POST"}, 
     * options={"description"="Ajouter une catégorie de charge", "permission"="lOAD:CATEGORY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $loadCategory = $this->loadCategoryManager->create($content, $agency);
            $response = (new JsonHelper($loadCategory, 'La catégorie ' . $loadCategory->getLibelle() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['load-category','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['load-category','default']]);
    }

    /**
     * @Route("/{loadCategory}/edit", name="edit_load-category", methods={"POST"},
     * options={"description"="Modifier une categorie de charge", "permission"="lOAD:CATEGORY:EDIT"})
     */
    public function edit(Request $request, $loadCategory)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());  
            $loadCategory = $this->loadCategoryManager->update($data, $loadCategory, $agency);
            $response = (new JsonHelper($loadCategory, 'La catégorie ' . $loadCategory->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load-category','default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load-category','default']]);
        }

    }

    /**
     * @Route("/{loadCategory}/delete", name="delete_load-category", methods={"DELETE"},
     * options={"description"="Supprimer une categorie de charge", "permission"="lOAD:CATEGORY:DELETE"})
     */
    public function delete($loadCategory)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $loadCategory = $this->loadCategoryManager->delete($loadCategory, $agency);
            $response = (new JsonHelper(null, 'La catégorie ' . $loadCategory . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['load-category','default']]);
        }
        return $this->json($response, 200, []);
    }
}
