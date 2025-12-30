<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ProductionManager;
use App\Repository\Client\ProductionRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/production")
 */
class ProductionController extends AbstractController
{
    private $constructionRepository;
    private $productionRepository;
    private $productionManager;
    public function __construct(
        ConstructionRepository $constructionRepository,
        ProductionRepository $productionRepository,
        ProductionManager $productionManager
    ) {
        $this->constructionRepository = $constructionRepository;
        $this->productionRepository = $productionRepository;
        $this->productionManager = $productionManager;
    }

    /**
     * @Route("/", name="index_production", methods={"GET"}, 
     * options={"description"="Liste des réalisations", "permission"="PRODUCTION:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $construction = null;
        if (isset($data->construction) && TypeVariable::is_not_null($data->construction)) {
            $construction = $this->constructionRepository->findOneByUuid($data->construction);
        }

        if ($construction) {           
            $productions = $this->productionRepository->findBy(['agency' => $agency, 'construction' => $construction], ['createdAt' => 'DESC']);
            return $this->json($productions, 200, [], ['groups' => ['production']]);
        }
        $productions = $this->productionRepository->findBy(['agency' => $this->getUser()->getAgency()],['createdAt' => 'DESC'], 10);
        return $this->json($productions, 200, [], ['groups' => ['production']]);
    }

    /**
     * @Route("/new", name="new_production", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle réalisation", "permission"="PRODUCTION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $production = $this->productionManager->create($data, $agency);
            $response = (new JsonHelper($production, 'Realisation ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        }
        return $this->json($response, 200, [], ['groups' => ['production']]);
    }

    /**
     * @Route("/show", name="production_show", methods={"GET"}, 
     * options={"description"="Detail d une réalisation", "permission"="PRODUCTION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $production = $this->productionRepository->findOneByUuid($data->uuid);
            if(!$production){
                $response = (new JsonHelper($production, 'Realisation introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['production']]);
            }else{
                $response = (new JsonHelper($production, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['production']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['production']]);
        }
        return $this->json($production, 200, [], ['groups' => ['production','photo']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_production", methods={"POST"}, 
     * options={"description"="Validation d'une réalisation", "permission"="PRODUCTION:VALIDATE"})
     */
    public function validate(Request $request, $uuid)
    {
        try {
            $production = $this->productionManager->validate($uuid);
            $response = (new JsonHelper($production, 'Realisation validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['production']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['production']]);
        }
        return $this->json($response, 200, [], ['groups' => ['production']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_production", methods={"POST"},
     * options={"description"="Modifier une réalisation", "permission"="PRODUCTION:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $production = $this->productionManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($production, 'Modifier avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['production']]);
        }
        return $this->json($response, 200, [], ['groups' => ['production']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_production", methods={"DELETE"},
     * options={"description"="Supprimer une réalisation", "permission"="PRODUCTION:DELETE"})
     */
    public function delete($uuid)
    {
        $production = $this->productionRepository->findOneByUuid($uuid);
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $production = $this->productionManager->delete($production, $agency);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Realisation supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['production']]);
        }
        return $this->json($response, 200, []);
    }

}
