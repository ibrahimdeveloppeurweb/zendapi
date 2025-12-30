<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\GestionnaireManager;
use App\Repository\Client\GestionnaireRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/gestionnaire")
 */
class GestionnaireController extends AbstractController
{
    private $gestionnaireRepository;
    private $gestionnaireManager;
    private $contraintManager;
    public function __construct(
        GestionnaireManager $gestionnaireManager,
        ContraintManager $contraintManager,
        GestionnaireRepository $gestionnaireRepository
    ) {
        $this->gestionnaireManager = $gestionnaireManager;
        $this->gestionnaireRepository = $gestionnaireRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_gestionnaire", methods={"GET"},
     * options={"description"="Liste des gestionnaires", "permission"="GESTIONNAIRE:LIST"})
     */
    public function index()
    {
        $gestionnaires = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $gestionnaires = $this->gestionnaireRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gestionnaire']]);
        }
        return $this->json($gestionnaires, 200, [], ['groups' => ['gestionnaire']]);
    }



    /**
     * @Route("/show", name="gestionnaire_show", methods={"GET"},
     * options={"description"="Details d'un gestionnaire", "permission"="GESTIONNAIRE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $gestionnaire = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $gestionnaire = $this->gestionnaireRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gestionnaire']]);
        }
        return $this->json($gestionnaire, 200, [], ['groups' => ['gestionnaire']]);
    }

    /**
     * @Route("/new", name="new_gestionnaire", methods={"POST"}, 
     * options={"description"="Ajouter un gestionnaire", "permission"="GESTIONNAIRE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $gestionnaire = $this->gestionnaireManager->create($data, $agency);
            $response = (new JsonHelper($gestionnaire, 'Gestionnaire ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gestionnaire']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gestionnaire']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_gestionnaire", methods={"POST"},
     * options={"description"="Modifier un gestionnaire", "permission"="GESTIONNAIRE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $gestionnaire = $this->gestionnaireManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($gestionnaire, 'Le gestionnaire a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gestionnaire']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gestionnaire', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_gestionnaire", methods={"DELETE"},
     * options={"description"="Supprimer un gestionnaire", "permission"="GESTIONNAIRE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $gestionnaire = $this->gestionnaireManager->delete($uuid,$agency);
            $response = (new JsonHelper(null, 'Le gestionnaire a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gestionnaire']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gestionnaire']]);
    }
}
