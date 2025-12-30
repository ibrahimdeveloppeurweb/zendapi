<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\InventoryManager;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\InventoryRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/inventory")
 */
class InventoryController extends AbstractController
{
    private $inventoryManager;
    private $inventoryRepository;
    private $tenantRepository;
    public function __construct(
        InventoryRepository $inventoryRepository,
        TenantRepository $tenantRepository,
        InventoryManager $inventoryManager
    ) {
        $this->inventoryManager = $inventoryManager;
        $this->inventoryRepository = $inventoryRepository;
        $this->tenantRepository = $tenantRepository;
    }

    /**
     * @Route("/", name="index_inventory", methods={"GET"},
     * options={"description"="Liste des etats des lieux", "permission"="INVENTORY:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $tenant = null;
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }
        if ($tenant) {
            $inventories = $this->inventoryRepository->findByTenant($tenant, $agency, $this->getUser());
            return $this->json($inventories, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        }
        // $inventories = $this->inventoryRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 30);
        $inventories = $this->inventoryRepository->findByAttribution($this->getUser(), $data, $agency, $tenant);
        return $this->json($inventories, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/new", name="new_inventory", methods={"POST"},
     * options={"description"="Ajouter un nouvel etat des lieux", "permission"="INVENTORY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $inventory = $this->inventoryManager->create($data, $agency);
            $response = (new JsonHelper($inventory, 'Etat des lieux ajouté avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventory']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/create/piece", name="create_piece_inventory", methods={"POST"},
     * options={"description"="Enregistrer la piece pour l'etat des lieux", "permission"="INVENTORY:CREATE:PIECE"})
     */
    public function createByPiece(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $inventory = $this->inventoryManager->createByPiece($data, $agency);
            $response = (new JsonHelper($inventory, 'Sauvegarde effectué avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventory']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_inventory", methods={"POST"}, 
     * options={"description"="Modifier un etat des lieux", "permission"="INVENTORY:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $inventory = $this->inventoryManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($inventory, 'Etat des lieux modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/validate", name="validate_inventory", methods={"POST"}, 
     * options={"description"="Validation un etat des lieux", "permission"="INVENTORY:VALIDATE"})
     */
    public function validate(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
          
            $inventory = $this->inventoryManager->validate($data);
            $response = (new JsonHelper($inventory, 'Etat des lieux validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/signed", name="signed_inventory", methods={"POST"}, 
     * options={"description"="Ajouter le état des lieux signé", "permission"="INVENTORY:SIGNED"})
     */
    public function signed(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $signed = $this->inventoryManager->signed($data);
            $response = (new JsonHelper($signed, 'Le  état des lieux signé a été ajouté avec succès.', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['signed', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['signed', 'file', 'photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_inventory", methods={"DELETE"},
     * options={"description"="Supprimer un etat des lieux", "permission"="INVENTORY:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->inventoryManager->delete($uuid);
            $response = (new JsonHelper(null, 'L\'état des lieux a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['inventory', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
