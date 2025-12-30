<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\Terminate;
use App\Manager\Client\TerminateManager;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/terminate")
 */
class TerminateController extends AbstractController
{
    private $terminateRepository;
    private $tenantRepository;
    private $terminateManager;
    public function __construct(
        TerminateRepository $terminateRepository,
        TerminateManager $terminateManager,
        TenantRepository $tenantRepository
    ) {
        $this->terminateRepository = $terminateRepository;
        $this->tenantRepository = $tenantRepository;
        $this->terminateManager = $terminateManager;
    }

    /**
     * @Route("/", name="index_terminate", methods={"GET"},
     * options={"description"="Liste des resiliations", "permission"="TERMINATE:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenant = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }
        if ($tenant) {
            $terminates = $this->terminateRepository->findByTenant($agency, $tenant, $this->getUser());
            return $this->json($terminates, 200, [], ['groups' => ['terminate', 'photo', 'folder']]);
        }
        // $terminates = $this->terminateRepository->findBy(['agency' => $this->getUser()->getAgency()], ['createdAt' => 'DESC'], 30);
        $terminates = $this->terminateRepository->findByAttribution($this->getUser(), $data, $agency, $tenant);
        return $this->json($terminates, 200, [], ['groups' => ['terminate']]);
    }

    /**
     * @Route("/new", name="new_terminate", methods={"POST"},
     * options={"description"="Ajouter une nouvelle résiliation", "permission"="TERMINATE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $terminate = $this->terminateManager->create($data, $agency, true);
            $response = (new JsonHelper(
                $terminate,
                'La résiliation du contrat a été enregistrée avec succès',
                'success',
                200,
                []
            ))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminate']]);
    }

    /**
     * @Route("/{terminate}/edit", name="edit_terminate", methods={"POST"},
     * options={"description"="Modifier une résiliation de contrat", "permission"="TERMINATE:EDIT"})
     */
    public function edit(Request $request, $terminate)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $terminate = $this->terminateManager->update($data, $terminate, $agency);
            $response = (new JsonHelper($terminate, 'La résiliation du contrat ' . $terminate->getContract()->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminate']]);
    }

    /**
     * @Route("/activate", name="activate_contract", methods={"POST"},
     * options={"description"="Validation de la résiliation", "permission"="TERMINATE:ACTIVATE"})
     */
    public function activate(Request $request)
    {
        $data = \json_decode($request->getContent());
       
        try {
            $terminate = $this->terminateManager->activate($data);
            $response = (new JsonHelper(
                $terminate,
                'La résiliation du contrat a été validé avec succès.',
                'success',
                200,
                []
            ))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminate']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_terminate", methods={"DELETE"}, 
     * options={"description"="Annuler une resiliation", "permission"="TERMINATE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            /** @var Terminate $terminate */
            $terminate = $this->terminateManager->delete($uuid);
            $name = $terminate->getContract()->getLibelle();
            $response = (new JsonHelper(null, 'La résiliation du contrat ' . $name . ' a été annulée', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminate']]);
        }
        return $this->json($response, 200, []);
    }
}
