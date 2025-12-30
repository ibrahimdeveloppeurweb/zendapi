<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\EquipmentManager;
use App\Manager\Client\TypeBienManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\EquipmentRepository;
use App\Repository\Client\TypeBienRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/type/bien")
 */
class TypeBienController extends AbstractController
{
    private $typeBienManager;
    private $typeBienRepository;
    public function __construct(
        TypeBienManager $typeBienManager,
        TypeBienRepository $typeBienRepository
    ) {
        $this->typeBienManager = $typeBienManager;
        $this->typeBienRepository = $typeBienRepository;
    }

    /**
     * @Route("/", name="index_type_bien", methods={"GET"},
     * options={"description"="Liste des type de bien", "permission"="TYPE:BIEN:LIST"})
     */
    public function index(Request $request): Response
    {
        $equipments = $this->typeBienRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 10);
        return $this->json($equipments, 200, [], ['groups' => ['type_bien']]);
    }

    /**
     * @Route("/new", name="new_type_bien", methods={"POST"},
     * options={"description"="Ajouter un nouvel type de bien", "permission"="TYPE:BIEN:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $typeBien = $this->typeBienManager->create($data, $agency);
            $response = (new JsonHelper($typeBien, 'Le type de bien a été ajouté avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['type_bien']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['type_bien']]);
        }
        return $this->json($response, 200, [], ['groups' => ['type_bien']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_type_bien", methods={"POST"}, 
     * options={"description"="Modifier un type de bien", "permission"="TYPE:BIEN:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $equipment = $this->typeBienManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($equipment, 'Le type de bien a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['type_bien']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['type_bien']]);
        }
        return $this->json($response, 200, [], ['groups' => ['type_bien']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_type_bien", methods={"DELETE"},
     * options={"description"="Supprimer un type de bien", "permission"="TYPE:BIEN:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->typeBienManager->delete($uuid);
            $response = (new JsonHelper(null, 'Le type de bien a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['type_bien']]);
        }
        return $this->json($response, 200, []);
    }
}
