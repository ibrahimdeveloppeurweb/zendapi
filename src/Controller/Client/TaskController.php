<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TaskManager;
use App\Repository\Client\TaskRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/task")
 */
class TaskController extends AbstractController
{
    private $taskManager;
    private $taskRepository;
    public function __construct(
        TaskManager $taskManager,
        TaskRepository $taskRepository
    )
    {
        $this->taskManager = $taskManager;    
        $this->taskRepository = $taskRepository;
    }

    /**
     * @Route("/", name="index_task", methods={"GET"}, 
     * options={"description"="Liste des tâches", "permission"="TASK:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());  
        try { 
            $tasks = $this->taskRepository->findBy(['agency' => $agency,'groups' => 'task'], ['id' => 'ASC']);            
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['task']]);
        }
        return $this->json($tasks, 200, [], ['groups' => ['task']]);          
    }

    /**
     * @Route("/show", name="task_show", methods={"GET"},
     * options={"description"="Détails d'une tâche d'un lot de travaux", "permission"="TASK:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tasks = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $tasks = $this->taskRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['task']]);
        }
        return $this->json($tasks, 200, [], ['groups' => ['task']]);
    }

    /**
     * @Route("/new", name="new_task", methods={"POST"}, 
     * options={"description"="Créer une nouvelle tâche d'un lot de travaux", "permission"="TASK:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->get('data'));
            $homes = \json_decode($request->get('homes'));
            $agency = AgencyHelper::agency($this->getUser()); 
            $tasks = $this->taskManager->create($data, $homes, $agency);
            $response = (new JsonHelper($tasks, 'La tâche à créé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['task', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['task']]);
    }

     /**
     * @Route("/edit", name="edit_task", methods={"POST"}, 
     * options={"description"="Modifier les tâches d'un lot de travaux", "permission"="TASK:EDIT"})
     */
    public function edit(Request $request)
    {
        try {
            $data = \json_decode($request->get('data'));
            $home = \json_decode($request->get('home'));            
            $agency = AgencyHelper::agency($this->getUser());             
            $tasks = $this->taskManager->update($data, $data->home, $agency);
            $response = (new JsonHelper($tasks, 'La tâche à créé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['task', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['task']]);
    }


    /**
     * @Route("/{uuid}/delete", name="delete_task", methods={"DELETE"},
     * options={"description"="Supprimer une tâche d'un lot de travaux", "permission"="TASK:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $tasks = $this->taskManager->delete($uuid);
            $response = (new JsonHelper(null, 'La tâche a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['task']]);
        }
        return $this->json($response, 200, [], ['groups' => ['task']]);
    }

}