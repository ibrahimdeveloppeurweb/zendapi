<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Manager\Client\RecommandationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\RecommandationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/agency/recommandation")
 */
class RecommandationController  extends AbstractController
{

    private $recommandationManager;
    private $recommandationRepository;

    public function __construct(
        RecommandationManager $recommandationManager,
        RecommandationRepository $recommandationRepository
    ) {
        $this->recommandationManager = $recommandationManager;
        $this->recommandationRepository = $recommandationRepository;
    }
    /**
     * @Route("/", name="index_recommandation", methods={"GET"},
     * options={"description"="Liste des recommandations", "permission"="RECOMMANDATION:LIST"})
     */
    public function index()
    {
        $recommandations = [];
        try {
            $recommandations = $this->recommandationRepository->findBy([], ['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['recommandation']]);
        }
        return $this->json($recommandations, 200, [], ['groups' => ['recommandation']]);
    }

    /**
     * @Route("/show", name="recommandation_show", methods={"GET"},
     * options={"description"="Details d'une recommandation", "permission"="RECOMMANDATION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $recommandation = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $recommandation = $this->recommandationRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['recommandation']]);
        }
        return $this->json($recommandation, 200, [], ['groups' => ['recommandation']]);
    }

    /**
     * @Route("/new", name="new_recommandation", methods={"POST"}, 
     * options={"description"="Ajouter une recommandation", "permission"="RECOMMANDATION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $recommandation = $this->recommandationManager->create($data);
            $response = (new JsonHelper($recommandation, 'La recommandation ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['recommandation']]);
        }
        return $this->json($response, 200, [], ['groups' => ['recommandation']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_recommandation", methods={"POST"},
     * options={"description"="Modifier une recommandation", "permission"="RECOMMANDATION:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $recommandation = $this->recommandationManager->update($data, $uuid);
            $response = (new JsonHelper($recommandation, 'La recommandation a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['recommandation']]);
        }
        return $this->json($response, 200, [], ['groups' => ['recommandation', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_recommandation", methods={"DELETE"},
     * options={"description"="Supprimer une recommandation", "permission"="RECOMMANDATION:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->recommandationManager->delete($uuid);
            $response = (new JsonHelper(null, 'La recommandation a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['recommandation']]);
        }
        return $this->json($response, 200, [], ['groups' => ['recommandation']]);
    }
}
