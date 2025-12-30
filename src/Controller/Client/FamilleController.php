<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\FamilleManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\FamilleRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/famille")
 */
class FamilleController extends AbstractController
{
    private $familleManager;
    private $contraintManager;
    private $familleRepository;

    public function __construct(
        FamilleManager $familleManager,
        ContraintManager $contraintManager,
        FamilleRepository $familleRepository
    ) {
        $this->familleManager = $familleManager;
        $this->contraintManager = $contraintManager;  
        $this->familleRepository = $familleRepository;  
    }

    /**
     * @Route("/", name="index_famille", methods={"GET"}, 
     * options={"description"="Liste des familles", "permission"="FAMILLE:LIST"})
     */
    public function index()
    {
        $familles = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $familles = $this->familleRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['famille', "default"]]);
        }
        return $this->json($familles, 200, [], ['groups' => ['famille', "default"]]);        
    }

    /**
     * @Route("/new", name="new_famille", methods={"POST"}, 
     * options={"description"="Ajouter une famille", "permission"="FAMILLE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $famille = $this->familleManager->create($data, $agency);
            $response = (new JsonHelper($famille, 'Ajout de famille enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['famille','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['famille','default']]);
    }

    /**
     * @Route("/show", name="famille_show", methods={"GET"}, 
     * options={"description"="Details d'une famille", "permission"="FAMILLE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $famille = $this->familleRepository->findOneByUuid($data->uuid);
            if(!$famille){
                $response = (new JsonHelper($famille, 'Famille introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['famille', "default"]]);
            }else{
                $response = (new JsonHelper($famille, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['famille', "default"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['famille', "default"]]);
        }
        return $this->json($famille, 200, [], ['groups' => ['famille', "default"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="famille_edit", methods={"POST"},
     * options={"description"="Modifier une famille", "permission"="FAMILLE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $data = json_decode($request->getContent());
        $famille = $this->familleManager->update($data, $uuid);
        $this->getDoctrine()->getManager()->flush();
        $response = (new JsonHelper($famille, 'famille modifié avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['famille', "default"]]);
    }

    /**
     * @Route("/{uuid}/delete", name="famille_delete", methods={"DELETE"},
     * options={"description"="Supprimer une famille", "permission"="FAMILLE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->familleManager->delete($uuid, $agency);           
            $response = (new JsonHelper(null, 'Famille  supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['famille', "default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['famille', "default"]]);
    }
}