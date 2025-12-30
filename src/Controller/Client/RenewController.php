<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\RenewManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\RenewRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/renew/contract")
 */
class RenewController  extends AbstractController
{
    private $renewRepository;    
    private $renewManager;
    private $contraintManager;
    public function __construct(
        RenewRepository $renewRepository,
        RenewManager $renewManager,
        ContraintManager $contraintManager
    ) {        
        $this->renewRepository = $renewRepository;
        $this->renewManager = $renewManager;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_renew", methods={"GET"},
     * options={"description"="Liste des renouvellements", "permission"="RENEW:LIST"})
     */
    public function index(Request $request)
    {
        $renews = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {            
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            // $renews = $this->renewRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 30);
            $renews = $this->renewRepository->findByAttribution($this->getUser(), $data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['renew']]);
        }
        return $this->json($renews, 200, [], ['groups' => ['renew']]);                       
    }

    /**
     * @Route("/new", name="new_renew", methods={"POST"},
     * options={"description"="Ajouter une nouveau renouvellement", "permission"="RENEW:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $renew = $this->renewManager->create($data, $agency);
            $response = (new JsonHelper($renew, 'Ajouter avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['renew']]);
        }
        return $this->json($response, 200, [], ['groups' => ['renew']]);
    }

    /**
     * @Route("/{renew}/edit", name="edit_renew", methods={"POST"},
     * options={"description"="Modifier un renouvellement", "permission"="RENEW:EDIT"})
     */
    public function edit(Request $request, $renew)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $renew = $this->renewManager->update($data, $renew, $agency);
            $response = (new JsonHelper($renew, 'Modifier avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['renew']]);
        }
        return $this->json($response, 200, [], ['groups' => ['renew']]);
    }

    /**
     * @Route("/activate", name="activate_renew", methods={"POST"}, 
     * options={"description"="Activation d'un renouvellement", "permission"="RENEW:ACTIVATE"})
     */
    public function activate(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $renew = $this->renewManager->activate($data);
            $response = (new JsonHelper($renew, 'Renouvellement activé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['renew']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['renew']]);
        }
        return $this->json($response, 200, [], ['groups' => ['renew']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_renew", methods={"DELETE"},
     * options={"description"="Supprimer un renouvellement", "permission"="RENEW:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->renewManager->delete($uuid, $agency);
            $response = (new JsonHelper(null, 'Supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['renew']]);
        }
        return $this->json($response, 200, [], ['groups' => ['renew']]);
    }
}
