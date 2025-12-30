<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\InventoryModelManager;
use App\Repository\Client\HomeTypeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\InventoryModelRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/inventory/model")
 */
class InventoryModelController extends AbstractController
{
    private $typeRepository;
    private $inventoryModelManager;
    private $inventoryModelRepository;
    public function __construct(
        HomeTypeRepository $typeRepository,
        InventoryModelManager $inventoryModelManager,
        InventoryModelRepository $inventoryModelRepository
    ) {
        $this->typeRepository = $typeRepository;
        $this->inventoryModelManager = $inventoryModelManager;
        $this->inventoryModelRepository = $inventoryModelRepository;
    }

    /**
     * @Route("/", name="index_inventory_model", methods={"GET"},
     * options={"description"="Liste des models d'etat des lieux", "permission"="INVENTORY:MODEL:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $homeType = null;
        if (isset($data->homeType) && TypeVariable::is_not_null($data->homeType)) {
            $homeType = $this->typeRepository->findOneByUuid($data->homeType);
        }
        if ($homeType) {
            $models = $this->inventoryModelRepository->findBy(['type' => $homeType], ['createdAt' => 'DESC'], 30);
            return $this->json($models, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
        }
        $models = $this->inventoryModelRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 30);
        return $this->json($models, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/new", name="new_inventory_model", methods={"POST"},
     * options={"description"="Ajouter un nouveau model d'etat des lieux", "permission"="INVENTORY:MODEL:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $model = $this->inventoryModelManager->create($data, $agency);
            $response = (new JsonHelper($model, 'Model d\'etat des lieux ajouté avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventoryM']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/create/piece", name="create_piece_inventory_model", methods={"POST"},
     * options={"description"="Enregistrer la piece pour le model d'etat des lieux", "permission"="INVENTORY:MODEL:CREATE:PIECE"})
     */
    public function createByPiece(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $model = $this->inventoryModelManager->createByPiece($data, $agency);
            $response = (new JsonHelper($model, 'Sauvegarde effectué avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventoryM']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_inventory_model", methods={"POST"}, 
     * options={"description"="Modifier un model d'etat des lieux", "permission"="INVENTORY:MODEL:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $model = $this->inventoryModelManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($model, 'Model d\'tat des lieux modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/show", name="show_inventory_model", methods={"GET"},
     * options={"description"="Détails d'un model d'etat des lieux", "permission"="INVENTORY:MODEL:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $model = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $model = $this->inventoryModelRepository->findOneByUuid($data->uuid);
                return $this->json($model, 200, [], ['groups' => ['inventoryM', 'photo','folder']]);
            }else {
                if (!$model) {
                    throw new ExceptionApi(' Model état des lieux est introuvable.', 
                        ['msg' => 'Model état des lieux est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventoryM']]);
        }
        return $this->json($model, 200, [], ['groups' => ['inventoryM','photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_inventory_model", methods={"DELETE"},
     * options={"description"="Supprimer un model d'etat des lieux", "permission"="INVENTORY:MODEL:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->inventoryModelManager->delete($uuid);
            $response = (new JsonHelper(null, 'Model d\'état des lieux a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventoryM', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
