<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\WorksiteManager;
use App\Repository\Client\WorksiteRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/worksite")
 */
class WorksiteController extends AbstractController
{
    private $worksiteManager;
    private $worksiteRepository;
    public function __construct(
        WorksiteManager $worksiteManager,
        WorksiteRepository $worksiteRepository
    ) {
        $this->worksiteManager = $worksiteManager;
        $this->worksiteRepository = $worksiteRepository;
    }

    /**
     * @Route("/", name="index_worksite", methods={"GET"}, 
     * options={"description"="Liste des chantiers", "permission"="WORKSITE:LIST"})
     */
    public function index(): Response
    {
        $worksites = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());  
            $worksites = $this->worksiteRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 20);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['worksite']]);
        }
        return $this->json($worksites, 200, [], ['groups' => ['worksite']]);          
    }

    /**
     * @Route("/show", name="show_worksite", methods={"GET"},
     * options={"description"="Details d'un type de chantier", "permission"="WORKSITE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $worksite = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $worksite = $this->worksiteRepository->findOneByUuid($data->uuid);
            }
            $response = (new JsonHelper($worksite, null, 'success', 201, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['worksite']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['worksite']]);
        }
        return $this->json($worksite, 200, [], ['groups' => ['worksite']]);
    }

    /**
     * @Route("/new", name="new_worksite", methods={"POST"}, 
     * options={"description"="Ajouter un type de chantier", "permission"="WORKSITE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $worksite = $this->worksiteManager->create($content, $agency);
            $response = (new JsonHelper($worksite, 'Le type de chantier ' . $worksite->getLibelle() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['worksite']]);
        }
        return $this->json($response, 200, [], ['groups' => ['worksite']]);
    }

    /**
     * @Route("/{worksite}/edit", name="edit_worksite", methods={"POST"},
     * options={"description"="Modifier un type de chantier", "permission"="WORKSITE:EDIT"})
     */
    public function edit(Request $request, $worksite)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());  
            $worksite = $this->worksiteManager->update($data, $worksite, $agency);
            $response = (new JsonHelper($worksite, 'Le type de chantier ' . $worksite->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['worksite', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['worksite', 'file', 'folder']]);
        }

    }

    /**
     * @Route("/{worksite}/delete", name="delete_worksite", methods={"DELETE"},
     * options={"description"="Supprimer un type de chantier", "permission"="WORKSITE:DELETE"})
     */
    public function delete($worksite)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $worksite = $this->worksiteManager->delete($worksite, $agency);
            $response = (new JsonHelper(null, 'Le type de chantier ' . $worksite . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['worksite', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
