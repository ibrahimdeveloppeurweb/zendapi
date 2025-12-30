<?php

namespace App\Controller\Provider;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use Symfony\Component\HttpFoundation\Request;
use App\Manager\Provider\JobManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Provider\JobRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/job")
 */
class JobController extends AbstractController
{
    private $jobManager;
    private $jobRepository;
    private $contraintManager;
    public function __construct(
        JobManager $jobManager,
        JobRepository $jobRepository,
        ContraintManager $contraintManager
    ) {
        $this->jobManager = $jobManager;
        $this->jobRepository = $jobRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_job", methods={"GET"},
     * options={"description"="Liste des corps de job", "permission"="JOB:LIST"})
     */
    public function index()
    {
        $jobs = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $jobs = $this->jobRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['job','default']]);
        }
        return $this->json($jobs, 200, [], ['groups' => ['job', 'default']]);
    }

    /**
     * @Route("/show", name="job_show", methods={"GET"},
     * options={"description"="Details d'un coprs de job", "permission"="JOB:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $job = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $job = $this->jobRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['job','default']]);
        }
        return $this->json($job, 200, [], ['groups' => ['job','default']]);
    }

    /**
     * @Route("/new", name="new_job", methods={"POST"}, 
     * options={"description"="Ajouter un coprs de job", "permission"="JOB:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $job = $this->jobManager->create($data, $agency);
            $response = (new JsonHelper($job, 'Coprs de metier ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['job','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['job','default']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_job", methods={"POST"},
     * options={"description"="Modifier un coprs de job", "permission"="JOB:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $job = $this->jobManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($job, 'Le corps de metier' . $job->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['job','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['job', 'file', 'folder','default']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_job", methods={"DELETE"},
     * options={"description"="Supprimer un corps de metier", "permission"="JOB:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->jobManager->delete($uuid,$agency);
            $response = (new JsonHelper(null, 'Le corps de metier a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['job']]);
        }
        return $this->json($response, 200, [], ['groups' => ['job']]);
    }
}
