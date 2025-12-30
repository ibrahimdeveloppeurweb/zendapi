<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\IsletManager;
use App\Repository\Client\IsletRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/islet")
 */
class IsletController extends AbstractController
{
    private $isletRepository;
    private $subdivisionRepository;
    private $isletManager;

    public function __construct(
        IsletRepository $isletRepository,
        SubdivisionRepository $subdivisionRepository,
        IsletManager $isletManager
    ) {
        $this->isletRepository = $isletRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->isletManager = $isletManager;
    }

    /**
     * @Route("/", name="index_islet", methods={"GET"}, 
     * options={"description"="Liste des ilots", "permission"="ISLET:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $subdivision = null;
        $agency = AgencyHelper::agency($this->getUser());
        if ($data->subdivisionUuid && TypeVariable::is_not_null($data->subdivisionUuid)) {
            $subdivision = $this->subdivisionRepository->findOneByUuid($data->subdivisionUuid);
        }
        if ($subdivision) {
            $islets = $this->isletRepository->findBy(['agency' => $agency, 'subdivision' => $subdivision,], ['createdAt' => 'DESC']);
            return $this->json($islets, 200, [], ['groups' => ['islet','islet:i', 'data']]);
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'LIST'){
            $islets = $this->isletRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        }else{
            $islets = $this->isletRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
        }
        return $this->json($islets, 200, [], ['groups' => ['islet','islet:i', 'data']]);
    }

    /**
     * @Route("/coords", name="coordonnees_islet", methods={"GET"}, 
     * options={"description"="Liste des  coordonnees géolocalisation des ilots", "permission"="ISLET:COORDONNEES"})
     */
    public function coordonnees(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $subdivision = null;
        $array = [];
        $agency = AgencyHelper::agency($this->getUser());
        if ($data->subdivisionUuid && TypeVariable::is_not_null($data->subdivisionUuid)) {
            $subdivision = $this->subdivisionRepository->findOneByUuid($data->subdivisionUuid);
        }
        if ($subdivision) {
            $islets = $this->isletRepository->findBy(['agency' => $agency, 'subdivision' => $subdivision,], ['createdAt' => 'DESC']);
            foreach ($islets as $key => $islet) {
                if (count($islet->getDatas()) > 0) { array_push($array, $islet); }
            }
            return $this->json($array, 200, [], ['groups' => ['islet','islet:i', 'data']]);
        }
        
        $islets = $this->isletRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
        foreach ($islets as $key => $islet) {
            if (count($islet->getDatas()) > 0) { array_push($array, $islet); }
        }
        return $this->json($islets, 200, [], ['groups' => ['islet','islet:i', 'data']]);
    }
    
    
    /**
     * @Route("/show", name="islet_show", methods={"GET"},
     * options={"description"="Details d'un ilot", "permission"="ISLET:SHOW"})
     */
    public function show(Request $request)
    {
        
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $islet = $this->isletRepository->findOneByUuid($data->uuid);
            if (!$islet) {
                $response = (new JsonHelper($islet, 'ilot introuvable', 'success', 422, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['islet', 'data']]);
            } else {
                $response = (new JsonHelper($islet, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['islet', 'data']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['islet', 'data']]);
        }
        return $this->json($islet, 200, [], ['groups' => ['islet','photo', 'data']]);
    }

    /**
     * @Route("/new", name="new_islet", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau ilot", "permission"="ISLET:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $islet = $this->isletManager->create($data, $agency);
            $response = (new JsonHelper($islet, 'Ilot N°'.$islet->getNumero().' ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['islet']]);
        }
        return $this->json($response, 200, [], ['groups' => ['islet']]);
    }

    /**
     * @Route("/{islet}/edit", name="edit_islet", methods={"POST"}, 
     * options={"description"="Modifier un ilot", "permission"="ISLET:EDIT"})
     */
    public function edit(Request $request, $islet)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $islet = $this->isletManager->update($data, $islet, $agency);
            $response = (new JsonHelper($islet, 'Ilot N°'.$islet->getNumero().' modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['islet']]);
        }
        return $this->json($response, 200, [], ['groups' => ['islet']]);
    }

    /**
     * @Route("/coordonnee", name="data_islet", methods={"POST"}, 
     * options={"description"="Ajouter les coordonnees geotechniques d'un ilot", "permission"="ISLET:DATA"})
     */
    public function data(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $islet = $this->isletManager->data($data, $agency);
            $response = (new JsonHelper($islet, 'Coordonnees ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['islet', 'data']]);
        }
        return $this->json($response, 200, [], ['groups' => ['islet', 'data']]);
    }

    /**
     * @Route("/{islet}/delete", name="delete_islet", methods={"DELETE"}, 
     * options={"description"="Supprimer un ilot", "permission"="ISLET:DELETE"})
     */
    public function delete($islet)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $islet = $this->isletManager->delete($islet, $agency);
            $response = (new JsonHelper($islet, 'Ilot supprimé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['islet']]);
        }
        return $this->json($response, 200, [], ['groups' => ['islet']]);
    }
}