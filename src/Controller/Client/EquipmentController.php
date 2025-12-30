<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\EquipmentManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\EquipmentRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/equipment")
 */
class EquipmentController extends AbstractController
{
    private $equipmentManager;
    private $equipmentRepository;
    public function __construct(
        EquipmentManager $equipmentManager,
        EquipmentRepository $equipmentRepository
    ) {
        $this->equipmentManager = $equipmentManager;
        $this->equipmentRepository = $equipmentRepository;
    }

    /**
     * @Route("/", name="index_equipment", methods={"GET"},
     * options={"description"="Liste des etats des lieux", "permission"="EQUIPMENT:LIST"})
     */
    public function index(Request $request): Response
    {
        $equipments = $this->equipmentRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 10);
        return $this->json($equipments, 200, [], ['groups' => ['equipment']]);
    }

    /**
     * @Route("/new", name="new_equipment", methods={"POST"},
     * options={"description"="Ajouter un nouvel etat des lieux", "permission"="EQUIPMENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $equipment = $this->equipmentManager->create($data, $agency);
            $response = (new JsonHelper($equipment, 'L\'équipement a été ajouté avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['equipment']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['equipment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['equipment']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_equipment", methods={"POST"}, 
     * options={"description"="Modifier un etat des lieux", "permission"="EQUIPMENT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $equipment = $this->equipmentManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($equipment, 'L\'équipement a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['equipment']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['equipment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['equipment']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_equipment", methods={"DELETE"},
     * options={"description"="Supprimer un etat des lieux", "permission"="EQUIPMENT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->equipmentManager->delete($uuid);
            $response = (new JsonHelper(null, 'L\'équipement a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['equipment']]);
        }
        return $this->json($response, 200, []);
    }
}
