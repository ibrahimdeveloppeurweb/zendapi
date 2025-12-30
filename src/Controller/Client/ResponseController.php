<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ResponseManager;
use App\Repository\Client\ResponseRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/response")
 */
class ResponseController extends AbstractController
{
    private $responseManager;
    private $responseRepository;
    public function __construct(
        ResponseManager $responseManager,
        ResponseRepository $responseRepository
    ) {
        $this->responseManager = $responseManager;
        $this->responseRepository = $responseRepository;
    }

    /**
     * @Route("/", name="index_response", methods={"GET"}, 
     * options={"description"="Liste des réponses officielle", "permission"="RESPONSE:LIST"})
     */
    public function index(Request $request)
    {
        $responses = [];
        try {
            $data = \json_decode(json_encode($request->query->all()));
            $responses = $this->responseRepository->findBy([], ['createdAt' => 'DESC']);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['response']]);
        }
        return $this->json($responses, 200, [], ['groups' => ['response']]);
    }

    /**
     * @Route("/show", name="response_show", methods={"GET"}, 
     * options={"description"="Détails d'une réponse", "permission"="RESPONSE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $response = null;
        try {
            if (isset($data->id) && TypeVariable::is_not_null($data->id)) {
                $response = $this->responseRepository->find($data->id);
            }
            if (!$response) {
                throw new ExceptionApi('Réponse introuvable.', [], 404);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['response']]);
        }
        return $this->json($response, 200, [], ['groups' => ['response']]);
    }

    /**
     * @Route("/new", name="new_response", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle réponse officielle", "permission"="RESPONSE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $resp = $this->responseManager->create($data, $agency);
            $response = (new JsonHelper($resp, 'Réponse ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['response']]);
        }
        return $this->json($response, 200, [], ['groups' => ['response']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_response", methods={"POST"}, 
     * options={"description"="Modifier une réponse officielle", "permission"="RESPONSE:EDIT"})
     */
    public function edit(Request $request, string $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $resp = $this->responseManager->update($data, $uuid);
            $response = (new JsonHelper($resp, 'Réponse modifiée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['response']]);
        }
        return $this->json($response, 200, [], ['groups' => ['response']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_response", methods={"DELETE"}, 
     * options={"description"="Supprimer une réponse officielle", "permission"="RESPONSE:DELETE"})
     */
    public function delete(Request $request, string $uuid)
    {
        try {
            $this->responseManager->delete($uuid);
            $response = (new JsonHelper(null, 'La réponse officielle a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['response']]);
        }
        return $this->json($response, 200, []);
    }
}
