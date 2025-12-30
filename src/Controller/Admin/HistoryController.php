<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Admin\History;
use App\Exception\ExceptionApi;
use App\Manager\Admin\HistoryManager;
use App\Repository\Admin\HistoryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/history")
 */
class HistoryController extends AbstractController
{
    private $historyManager;
    private $historyRepository;
    public function __construct(
        HistoryRepository $historyRepository,
        HistoryManager $historyManager
    ) {
        $this->historyRepository = $historyRepository;
        $this->historyManager = $historyManager;
    }

    /**
     * @Route("/", name="index_history", methods={"GET"}, 
     * options={"description"="Liste des mises a jours", "permission"="HISTORY:LIST"})
     */
    public function index()
    {
        $historys = $this->historyRepository->findBy([], ['createdAt' => 'DESC'], 10);
        return $this->json($historys, 200, [], ['groups' => ['history', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="show_history", methods={"GET"},
     * options={"description"="Détails d'une agence", "permission"="HISTORY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $history = null;
            if (isset($data->code) && TypeVariable::is_not_null($data->code)) {
                $history = $this->historyRepository->findOneByCode($data->code);
            } else if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $history = $this->historyRepository->findOneByUuid($data->uuid);
            }
            return $this->json($history, 200, [], ['groups' => ['history', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['history']]);
        }
        return $this->json($history, 200, [], ['groups' => ['history', 'photo']]);
    }

    /**
     * @Route("/new", name="new_history", methods={"POST"}, 
     * options={"description"="Ajouter une agence", "permission"="HISTORY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $history = $this->historyManager->create($data);
            $response = (new JsonHelper($history, 'L\'agence ' . $history->getLibelle() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['history', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['history', 'file', 'folder']]);
    }

    /**
     * @Route("/{history}/edit", name="edit_history", methods={"POST"}, 
     * options={"description"="Modifier une agence", "permission"="HISTORY:EDIT"})
     */
    public function edit(Request $request, $history)
    {
        try {
            $data = \json_decode($request->getContent());
            $history = $this->historyManager->update($history, $data);
            $response = (new JsonHelper($history, 'Agence' . $history->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['history']]);
        }

        return $this->json($response, 200, [], ['groups' => ['history']]);
    }

    /**
     * @Route("/{uuid}/{etat}", name="activate_history", methods={"POST"}, 
     * options={"description"="Activation et suspenssion d'une agence", "permission"="HISTORY:ACTIVATE"})
     */
    public function activate($uuid, $etat)
    {
        try {
            $history = $this->historyManager->activate($uuid, $etat);
            $response = (new JsonHelper($history, $history->getNom() . $history->getEtat() === History::ETAT['ACTIF'] ? ' activé' : 'suspendu ' . ' avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['history']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['history']]);
        }
        return $this->json($response, 200, [], ['groups' => ['history']]);
    }

    /**
     * @Route("/{history}/delete", name="delete_history", methods={"DELETE"},
     * options={"description"="Supprimer une agence", "permission"="HISTORY:DELETE"})
     */
    public function delete($history)
    {
        try {
            $history = $this->historyManager->delete($history);
            $response = (new JsonHelper(null, 'L\'agence a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['history', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['history', 'file', 'folder']]);
    }
}
