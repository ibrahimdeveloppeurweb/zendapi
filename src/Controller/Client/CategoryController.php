<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\CategoryManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\CategoryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/category")
 */
class CategoryController extends AbstractController
{
    private $categoryRepository;
    private $categoryManager;
    private $contraintManager;
    public function __construct(
        CategoryManager $categoryManager,
        ContraintManager $contraintManager,
        CategoryRepository $categoryRepository
    ) {
        $this->categoryManager = $categoryManager;
        $this->categoryRepository = $categoryRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_category", methods={"GET"},
     * options={"description"="Liste des catégories", "permission"="CATEGORY:LIST"})
     */
    public function index()
    {
        $categories = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $categories = $this->categoryRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['category']]);
        }
        return $this->json($categories, 200, [], ['groups' => ['category']]);
    }

    /**
     * @Route("/filter", name="category_filter", methods={"GET"},
     * options={"description"="Liste des categories pour le filtre", "permission"="CATEGORIE:FILTER"})
     */
    public function filter(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $categories = $this->categoryRepository->findByAgency($agency);
        return $this->json($categories, 200, [], ['groups' => ['filter']]);
    }

    /**
     * @Route("/show", name="category_show", methods={"GET"},
     * options={"description"="Details d'une catégorie", "permission"="CATEGORY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $category = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $category = $this->categoryRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['category']]);
        }
        return $this->json($category, 200, [], ['groups' => ['category']]);
    }

    /**
     * @Route("/new", name="new_category", methods={"POST"}, 
     * options={"description"="Ajouter une catégorie", "permission"="CATEGORY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $category = $this->categoryManager->create($data, $agency);
            $response = (new JsonHelper($category, 'Catégorie ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['category']]);
        }
        return $this->json($response, 200, [], ['groups' => ['category']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_category", methods={"POST"},
     * options={"description"="Modifier une catégorie", "permission"="CATEGORY:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $category = $this->categoryManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($category, 'La catégorie' . $category->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['category']]);
        }
        return $this->json($response, 200, [], ['groups' => ['category', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_category", methods={"DELETE"},
     * options={"description"="Supprimer une categorie", "permission"="CATEGORY:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $category = $this->categoryManager->delete($uuid,$agency);
            $response = (new JsonHelper(null, 'La catégorie a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ticket']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ticket']]);
    }
}
