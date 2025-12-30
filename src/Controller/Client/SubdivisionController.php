<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\SubdivisionManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SubdivisionRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/subdivision")
 */
class SubdivisionController extends AbstractController
{
    private $subdivisionRepository;
    private $subdivisionManager;
    private $contraintManager;
    public function __construct(
        SubdivisionRepository $subdivisionRepository,
        SubdivisionManager $subdivisionManager,
        ContraintManager $contraintManager
    ) {
        $this->subdivisionRepository = $subdivisionRepository;
        $this->subdivisionManager = $subdivisionManager;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_subdivision", methods={"GET"}, 
     * options={"description"="Liste des lotissements", "permission"="SUBDIVISION:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $subdivisions = [];
        try {            
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'LIST'){
                $subdivisions = $this->subdivisionRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 10);
            }else{
                $subdivisions = $this->subdivisionRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC']);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision', 'data']]);
        }
        return $this->json($subdivisions, 200, [], ['groups' => ['subdivision', 'data']]);  
    }

    /**
     * @Route("/coords", name="coordonnees_subdivision", methods={"GET"}, 
     * options={"description"="Liste des coordonnees lotissements", "permission"="SUBDIVISION:COORDONNEES"})
     */
    public function coordonnees(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $subdivisions = [];
        $array = [];
        try {            
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $subdivisions = $this->subdivisionRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC']);
            foreach ($subdivisions as $key => $subdivision) {
                if (count($subdivision->getDatas()) > 0) { array_push($array, $subdivision); }
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision', 'data']]);
        }
        return $this->json($array, 200, [], ['groups' => ['subdivision', 'data']]);  
    }

    /**
     * @Route("/new", name="new_subdivision", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau lotissement", "permission"="SUBDIVISION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $subdivision = $this->subdivisionManager->create($data, $agency);
            $response = (new JsonHelper($subdivision, 'Lotissement '.$subdivision->getNom().' ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision', 'data']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subdivision', 'data']]);
    }

    /**
     * @Route("/{subdivision}/edit", name="edit_subdivision", methods={"POST"}, 
     * options={"description"="Modifier un lotissement", "permission"="SUBDIVISION:EDIT"})
     */
    public function edit(Request $request, $subdivision)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $subdivision = $this->subdivisionManager->update($data, $subdivision, $agency);
            $response = (new JsonHelper($subdivision, 'Lotissement '.$subdivision->getNom().' modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision', 'data']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subdivision', 'data']]);
    }

    /**
     * @Route("/coordonnee", name="data_subdivision", methods={"POST"}, 
     * options={"description"="Ajouter les coordonnees geotechniques du lotissement", "permission"="SUBDIVISION:DATA"})
     */
    public function data(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $subdivision = $this->subdivisionManager->data($data, $agency);
            $response = (new JsonHelper($subdivision, 'Coordonnees ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision', 'data']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subdivision', 'data']]);
    }

    /**
     * @Route("/show", name="show_subdivision", methods={"GET"}, 
     * options={"description"="Détails d'un lotissement", "permission"="SUBDIVISION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $subdivision = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $subdivision = $this->subdivisionRepository->findOneByUuid($data->uuid);
                return $this->json($subdivision, 200, [], ['groups' => ['subdivision', 'data']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision', 'data']]);
        }
        return $this->json($subdivision, 200, [], ['groups' => ['subdivision','photo', 'data']]);
    }

    /**
     * @Route("/{subdivision}/delete", name="delete_subdivision", methods={"DELETE"}, 
     * options={"description"="Supprimer un lotissement", "permission"="SUBDIVISION:DELETE"})
     */
    public function delete($subdivision)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $subdivision = $this->subdivisionManager->delete($subdivision, $agency);
            $response = (new JsonHelper($subdivision, 'Supprimé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['subdivision']]);
        }
        return $this->json($response, 200, [], ['groups' => ['subdivision']]);
    }
}