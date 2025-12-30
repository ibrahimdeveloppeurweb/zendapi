<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\ConstructionManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use App\Helpers\AgencyHelper;
use App\Repository\Client\TicketRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/construction")
 */
class ConstructionController extends AbstractController
{
    private $constructionRepository;
    private $constructionManager;
    private $contraintManager;
    private $ticketRepository;
    public function __construct(
        ConstructionRepository $constructionRepository,
        ConstructionManager $constructionManager,
        ContraintManager $contraintManager,
        TicketRepository $ticketRepository
    ) {
        $this->constructionRepository = $constructionRepository;
        $this->constructionManager = $constructionManager;
        $this->contraintManager = $contraintManager;
        $this->ticketRepository = $ticketRepository;
    }

    /**
     * @Route("/", name="index_construction", methods={"GET"},
     * options={"description"="Liste des chantiers", "permission"="CONSTRUCTION:LIST"})
     */
    public function index(Request $request)
    {        
        $constructions = [];
        $ticket =null;
        $data = \json_decode(json_encode($request->query->all()));
        
        try {
            if(isset($data->ticket) && TypeVariable::is_not_null($data->ticket)) {
                $ticket =  $this->ticketRepository->findOneByUuid($data->ticket);
               
            }
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $constructions = $this->constructionRepository->findList($data,$agency,$ticket);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['construction']]);
        }
        return $this->json($constructions, 200, [], ['groups' => ['construction']]);       
    }
    
    /**
     * @Route("/show", name="construction_show", methods={"GET"},
     * options={"description"="Details d'un chantier", "permission"="CONSTRUCTION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $construction = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $construction = $this->constructionRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['construction']]);
        }
        return $this->json($construction, 200, [], ['groups' => ['construction']]);
    }

    /**
     * @Route("/new", name="new_construction", methods={"POST"},
     * options={"description"="Ajouter un nouveau chantier", "permission"="CONSTRUCTION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $construction = $this->constructionManager->create($data, AgencyHelper::agency($this->getUser()));
            $response = (new JsonHelper($construction, 'Chantier ' . $construction->getNom() . ' ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['construction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['construction']]);
    }

    /**
     * @Route("/dash/viewer", name="DASHBOARD WIDGET", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="CONSTRUCTION:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $constructions = $this->constructionRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($constructions, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['construction', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['construction', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_construction", methods={"POST"},
     * options={"description"="Modifier un chantier", "permission"="CONSTRUCTION:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $construction = $this->constructionManager->update($data, $uuid);
            $response = (new JsonHelper($construction, 'Le chantier' . $construction->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['construction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['construction', 'file', 'folder']]);
    }

    /**
     * @Route("/{construction}/delete", name="delete_construction", methods={"DELETE"},
     * options={"description"="Supprimer un chantier", "permission"="CONSTRUCTION:DELETE"})
     */
    public function delete($construction)
    {
        try {
            $construction = $this->constructionManager->delete($construction);
            $response = (new JsonHelper($construction, 'Le chantier '. $construction->getNom() .' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['construction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['construction']]);
    }
}
