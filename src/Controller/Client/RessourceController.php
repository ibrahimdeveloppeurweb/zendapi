<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\RessourceManager;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\FamilleRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\RessourceRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\HistoriqueRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SousFamilleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/ressource/tiers")
 */
class RessourceController extends AbstractController
{
    private $ressourceManager;
    private $contraintManager;
    private $rentalRepository;
    private $familleRepository;
    private $ressourceRepository;
    private $historiqueRepository;
    private $sousFamilleRepository;

    public function __construct(
        RessourceManager $ressourceManager,
        ContraintManager $contraintManager,
        RentalRepository $rentalRepository,
        FamilleRepository $familleRepository,
        RessourceRepository $ressourceRepository,
        HistoriqueRepository $historiqueRepository,
        SousFamilleRepository $sousFamilleRepository
    ) {
        $this->ressourceManager = $ressourceManager;
        $this->contraintManager = $contraintManager;  
        $this->rentalRepository = $rentalRepository;  
        $this->familleRepository = $familleRepository;  
        $this->ressourceRepository = $ressourceRepository;  
        $this->historiqueRepository = $historiqueRepository;  
        $this->sousFamilleRepository = $sousFamilleRepository;  
    }

    /**
     * @Route("/", name="index_ressource", methods={"GET"}, 
     * options={"description"="Liste des ressources", "permission"="RESSOURCE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $ressources = [];
        $famille = null;
        $rental = null;
        $sousFamille = null;

        $agency = AgencyHelper::agency($this->getUser());
        $this->contraintManager->actif($agency);
        if (isset($data->famille) && TypeVariable::is_not_null($data->famille)){
            $famille = $this->familleRepository->findOneByUuid($data->famille); 
        }
        if (isset($data->rental) && TypeVariable::is_not_null($data->rental)){
            $rental = $this->rentalRepository->findOneByUuid($data->rental); 
        }
        if (isset($data->sousFamille) && TypeVariable::is_not_null($data->sousFamille)){
            $famille = $this->sousFamilleRepository->findOneByUuid($data->sousFamille); 
        }
        if($rental){
            $ressources = $this->ressourceRepository->findByRental($agency, $rental);
            return $this->json($ressources, 200, [], ['groups' => ['ressource', 'photo', 'folder', 'default']]);   
        }

        $ressources = $this->ressourceRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        return $this->json($ressources, 200, [], ['groups' => ['ressource', 'photo', 'folder', 'default']]);       
    }

    /**
     * @Route("/new", name="new_ressource", methods={"POST"}, 
     * options={"description"="Ajouter une ressource", "permission"="RESSOURCE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ressource = $this->ressourceManager->create($data, $agency);
            $response = (new JsonHelper($ressource, 'Ajout de ressource enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ressource','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ressource','default']]);
    }

    /**
     * @Route("/assign", name="assignressource", methods={"POST"}, 
     * options={"description"="Assigner une ressource a une locative", "permission"="RESSOURCE:ASSIGN"})
     */
    public function assign(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ressource = $this->ressourceManager->assign($data, $agency);
            $response = (new JsonHelper($ressource, 'Ajout de ressource enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ressource','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ressource','default']]);
    }

    /**
     * @Route("/historique", name="ressource_historique", methods={"GET"}, 
     * options={"description"="historique d'une ressource", "permission"="RESSOURCE:HISTORIQUE"})
     */
    public function historique(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $ressource = null;
        $historiques = null;
        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $ressource = $this->ressourceRepository->findOneByUuid($data->uuid);

        if($ressource){
            if (isset($data->hors) && TypeVariable::is_not_null($data->hors)) {
                $historiques = $this->historiqueRepository->findBy(["ressource" => $ressource, "agency" => $agency,"horsService" => $data->hors], ['createdAt' => 'DESC']);
                return $this->json($historiques, 200, [], ['groups' => ['historique', 'photo', 'folder', 'default']]);  
            } else {
                $historiques = $this->historiqueRepository->findBy(["ressource" => $ressource, "agency" => $agency], ['createdAt' => 'DESC']);
                return $this->json($historiques, 200, [], ['groups' => ['historique', 'photo', 'folder', 'default']]);  
    
            }
            
        }

        $historiques = $this->historiqueRepository->findBy(["agency" => $agency]);
        return $this->json($historiques, 200, [], ['groups' => ['historique', "default"]]);
    }

    /**
     * @Route("/show", name="ressource_show", methods={"GET"}, 
     * options={"description"="Details d'une ressource", "permission"="RESSOURCE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $ressource = $this->ressourceRepository->findOneByUuid($data->uuid);
            if(!$ressource){
                $response = (new JsonHelper($ressource, 'Ressource introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['ressource', "default"]]);
            }else{
                $response = (new JsonHelper($ressource, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['ressource', "default"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ressource', "default"]]);
        }
        return $this->json($ressource, 200, [], ['groups' => ['ressource', "default"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="ressource_edit", methods={"POST"},
     * options={"description"="Modifier une ressource", "permission"="RESSOURCE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $data = json_decode($request->getContent());
        $ressource = $this->ressourceManager->update($data, $uuid);
        $this->getDoctrine()->getManager()->flush();
        $response = (new JsonHelper($ressource, 'ressource modifié avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['ressource', "default"]]);
    }

    /**
     * @Route("/hs", name="ressource_hors_service", methods={"POST"}, 
     * options={"description"="Hors service  une ressource", "permission"="RESSOURCE:HORS:SERVICE"})
     */
    public function hs(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $ressource = $this->ressourceManager->hs($data, $agency);
            $response = (new JsonHelper($ressource, 'Cette ressource est mis hors service avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ressource','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['ressource','default']]);
    }

    /**
     * @Route("/{uuid}/utilisation", name="utilisation_ressource", methods={"POST"},
     * options={"description"="Utilisation une ressource", "permission"="RESSOURCE:UTILISATION"})
     */
    public function utilisation($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $ressource = $this->ressourceManager->utilisation($uuid, $agency);
            $response = (new JsonHelper($ressource, 'Ressource  utilisé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ressource', "default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['ressource', "default"]]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_ressource", methods={"DELETE"},
     * options={"description"="Supprimer une ressource", "permission"="RESSOURCE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->ressourceManager->delete($uuid, $agency);           
            $response = (new JsonHelper(null, 'Ressource  supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['ressource', "default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['ressource', "default"]]);
    }
}