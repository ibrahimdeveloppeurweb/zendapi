<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\ProcedureManager;
use App\Repository\Client\ProcedureRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/procedure")
 */
class ProcedureController extends AbstractController
{
    private $procedureRepository;
    private $procedureManager;
    private $contraintManager;
    public function __construct(
        ProcedureManager $procedureManager,
        ContraintManager $contraintManager,
        ProcedureRepository $procedureRepository
    ) {
        $this->procedureManager = $procedureManager;
        $this->procedureRepository = $procedureRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_procedure", methods={"GET"},
     * options={"description"="Liste des procedures", "permission"="PROCEDURE:LIST"})
     */
    public function index()
    {

        $etapes = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $etapes = $this->procedureRepository->findBy(['agency' => $agency], ['id' => 'DESC']);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['procedure']]);
        }
        return $this->json($etapes, 200, [], ['groups' => ['default', 'procedure']]);
    }

    /**
     * @Route("/{uuid}/show", name="show_procedure", methods={"GET"},
     * options={"description"="Détails d'une procedure", "permission"="PROCEDURE:SHOW"})
     */
    public function show($uuid)
    {
        $etape = $this->procedureRepository->findOneByUuid($uuid);
        if (!$etape) {
            $response = (new JsonHelper($etape, 'Procedure introuvable', 'success', 422, []))->serialize();
            return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['procedure']]);
        } else {
            $response = (new JsonHelper($etape, null, 'success', 200, []))->serialize();
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'procedure']]);
    }

    /**
     * @Route("/new", name="new_procedure", methods={"POST"},
     * options={"description"="Ajouter une nouvelle procedure", "permission"="PROCEDURE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $etape = $this->procedureManager->create($data, $agency);
            $response = (new JsonHelper($etape, 'Procedure ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['procedure']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'procedure']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_procedure", methods={"POST"},
     * options={"description"="Modifier une procedure", "permission"="PROCEDURE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $etape = $this->procedureManager->update($data ,$uuid,$agency);
            $response = (new JsonHelper($etape, 'La procedure a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', 'procedure']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'procedure']]);
    }

    /**
     * @Route("/{etape}/delete", name="delete_procedure", methods={"DELETE"},
     * options={"description"="Supprimer une procedure", "permission"="PROCEDURE:DELETE"})
     */
    public function delete($etape)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $etape = $this->procedureManager->delete($etape);
            $response = (new JsonHelper(null, 'La procedure a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', 'procedure']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'procedure']]);
    }
}
