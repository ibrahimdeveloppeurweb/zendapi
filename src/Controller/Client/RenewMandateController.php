<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\RenewMandateManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\RenewMandateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/renew/mandate")
 */
class RenewMandateController  extends AbstractController
{
    private $renewMandateRepository;    
    private $renewMandateManager;
    private $contraintManager;
    public function __construct(
        RenewMandateRepository $renewMandateRepository,        
        RenewMandateManager $renewMandateManager,
        ContraintManager $contraintManager
    ) {        
        $this->renewMandateRepository = $renewMandateRepository;
        $this->renewMandateManager = $renewMandateManager;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_renew_mandate", methods={"GET"},
     * options={"description"="Liste des renouvellements de mandat", "permission"="RENEW:MANDATE:LIST"})
     */
    public function index(Request $request)
    {
      $renewMandates = [];
      try {            
        $data = \json_decode(json_encode($request->query->all()));
        $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
        $agency = AgencyHelper::agency($this->getUser());
        $owner = null;
        $house = null;
        // $renewMandates = $this->renewMandateRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 30);
        $renewMandates = $this->renewMandateRepository->findByAttribution($this->getUser(), $agency, $owner, $house, $data);
      } catch (ExceptionApi $e) {
        $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        return $this->json($response, $e->getCode(), [], ['groups' => ['renewMandate']]);
      }
      return $this->json($renewMandates, 200, [], ['groups' => ['renewMandate']]);   
    }

    /**
     * @Route("/new", name="new_renew_mandate", methods={"POST"},
     * options={"description"="Ajouter une nouveau renouvellement de mandat", "permission"="RENEW:MANDATE:NEW"})
     */
    public function new(Request $request)
    {
      try {
        $agency = AgencyHelper::agency($this->getUser());
        $data = \json_decode($request->getContent());
        $renewMandate = $this->renewMandateManager->create($data, $agency);
        $response = (new JsonHelper($renewMandate, 'Ajouter avec succès', 'success', 200, []))->serialize();
      } catch (ExceptionApi $e) {
        $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        return $this->json($response, $e->getCode(), [], ['groups' => ['renewMandate']]);
      }
      return $this->json($response, 200, [], ['groups' => ['renewMandate']]);
    }

    /**
     * @Route("/{renewMandate}/edit", name="edit_renew_mandate", methods={"POST"},
     * options={"description"="Modifier un renouvellement de mandat", "permission"="RENEW:MANDATE:EDIT"})
     */
    public function edit(Request $request, $renewMandate)
    {
      try {
        $data = \json_decode($request->getContent());
        $agency = AgencyHelper::agency($this->getUser());
        $renewMandate = $this->renewMandateManager->update($data, $renewMandate, $agency);
        $response = (new JsonHelper($renewMandate, 'Modifier avec succès', 'success', 200, []))->serialize();
      } catch (ExceptionApi $e) {
        $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        return $this->json($response, $e->getCode(), [], ['groups' => ['renewMandate']]);
      }
      return $this->json($response, 200, [], ['groups' => ['renewMandate']]);
    }

    /**
     * @Route("/{renewMandate}/activate", name="activate_renew_mandate", methods={"POST"}, 
     * options={"description"="Activation d'un renouvellement de mandat", "permission"="RENEW:MANDATE:ACTIVATE"})
     */
    public function activate(Request $request, $renewMandate)
    {
      try {
        $data = json_decode($request->getContent());
        $renewMandate = $this->renewMandateManager->activate($data->uuid);
        $response = (new JsonHelper($renewMandate, 'Renouvellement activé avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['renewMandate']]);
      } catch (ExceptionApi $e) {
        $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        return $this->json($response, $e->getCode(), [], ['groups' => ['renewMandate']]);
      }
      return $this->json($response, 200, [], ['groups' => ['renewMandate']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_renew_mandate", methods={"DELETE"},
     * options={"description"="Supprimer un renouvellement de mandat", "permission"="RENEW:MANDATE:DELETE"})
     */
    public function delete($uuid)
    {
      try {
        $agency = AgencyHelper::agency($this->getUser());
        $this->renewMandateManager->delete($uuid, $agency);
        $response = (new JsonHelper(null, 'Supprimé avec succès', 'success', 200, []))->serialize();
      } catch (ExceptionApi $e) {
        $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        return $this->json($response, $e->getCode(), [], ['groups' => ['renewMandate']]);
      }
      return $this->json($response, 200, [], ['groups' => ['renewMandate']]);
    }
}
