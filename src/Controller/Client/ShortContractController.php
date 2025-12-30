<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Repository\Client\TenantRepository;
use App\Manager\Client\ShortContractManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ShortContractRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/contract/short")
 */
class ShortContractController extends AbstractController
{
    private $contractManager;
    private $shortRepository;
    private $tenantRepository;
    public function __construct(
        TenantRepository $tenantRepository,
        ShortContractManager $contractManager,
        ShortContractRepository $shortRepository
    ) {
        $this->contractManager = $contractManager;
        $this->shortRepository = $shortRepository;
        $this->tenantRepository = $tenantRepository;
    }

    /**
     * @Route("/", name="index_short_contract", methods={"GET"},
     * options={"description"="Liste des contrats à court terme", "permission"="CONTRACT:SHORT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $tenant = null;
        $shorts = [];
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }

        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $data->etat && $tenant) {
            $shorts = $this->shortRepository->findBy(['agency' => $agency, 'tenant' => $tenant, 'etat' => $data->etat], ['createdAt' => 'DESC'], 10);
            return $this->json($shorts, 200, [], ['groups' => ['short-contract', 'photo', 'folder']]);
        }

        if ($tenant) {
            $shorts = $this->shortRepository->findBy(['agency' => $agency, 'tenant' => $tenant], ['createdAt' => 'DESC'], 10);
            return $this->json($shorts, 200, [], ['groups' => ['short-contract', 'photo', 'folder']]);
        }
        $shorts = $this->shortRepository->findBy(["agency" => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($shorts, 200, [], ['groups' => ['short-contract', 'photo', 'folder']]);
    }

    /**
     * @Route("/show", name="show_short_contract", methods={"GET"},
     * options={"description"="Details d'un contrat a court terme", "permission"="CONTRACT:SHORT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $short = $this->shortRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->code) && TypeVariable::is_not_null($data->code)) {
                $short = $this->shortRepository->findOneByCode($data->code);
            }
            return $this->json($short, 200, [], ['groups' => ['short-contract']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['short-contract']]);
        }
        return $this->json($short, 200, [], ['groups' => ['short-contract', 'photo']]);
    }

    /**
     * @Route("/new", name="new_short_contract", methods={"POST"},
     * options={"description"="Ajouter un nouveau contrat a court terme", "permission"="CONTRACT:SHORT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $contract = $this->contractManager->create($data, $agency);
            $response = (new JsonHelper($contract, 'Le contrat a été ajouté avec succès.', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['short-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
    }

    /**
     * @Route("/{contract}/edit", name="edit_short_contract", methods={"POST"},
     * options={"description"="Modifier un contrat a court terme", "permission"="CONTRACT:SHORT:EDIT"})
     */
    public function edit(Request $request, $contract)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $contract = $this->contractManager->update($data, $contract, $agency);
            $response = (new JsonHelper($contract, 'Le contrat a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['short-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
    }

    /**
     * @Route("/{uuid}/activate", name="activate_short_contract", methods={"POST"}, 
     * options={"description"="Activation d'un contrat", "permission"="CONTRACT:SHORT:ACTIVATE"})
     */
    public function activate($uuid)
    {
        try {
            $contract = $this->contractManager->activate($uuid);
            $response = (new JsonHelper($contract, 'Contrat activé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['short-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_short_contract", methods={"DELETE"},
     * options={"description"="Supprimer un contrat a court terme", "permission"="CONTRACT:SHORT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $contract = $this->contractManager->delete($uuid);
            $response = (new JsonHelper($contract, 'Le contrat a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['short-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
    }
}
