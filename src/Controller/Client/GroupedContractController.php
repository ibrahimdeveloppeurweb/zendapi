<?php

namespace App\Controller\Client;

use App\Manager\Client\GroupedContractManager;
use App\Repository\Client\GroupedContractRepository;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/grouped-contract")
 */
class GroupedContractController extends AbstractController
{
    private $contractRepository;
    private $tenantRepository;
    private $contractManager;
    public function __construct(
        GroupedContractRepository $contractRepository,
        TenantRepository $tenantRepository,
        GroupedContractManager $contractManager
    ) {
        $this->contractRepository = $contractRepository;
        $this->tenantRepository = $tenantRepository;
        $this->contractManager = $contractManager;
    }

    /**
     * @Route("/", name="index_grouped_contract", methods={"GET"},
     * options={"description"="Liste des contrats groupés", "permission"="CONTRACT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $tenant = null;
        $contracts = [];
        if (isset($data->tenantUuid) && TypeVariable::is_not_null($data->tenantUuid)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenantUuid);
        }

        $contracts = $this->contractRepository->findByAttribution($this->getUser(), $data, $agency, $tenant);
        return $this->json($contracts, 200, [], ['groups' => ['gcontract', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="show_grouped_contract", methods={"GET"},
     * options={"description"="Details d'un contrat groupé", "permission"="CONTRACT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $contrat = $this->contractRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->code) && TypeVariable::is_not_null($data->code)) {
                $contrat = $this->contractRepository->findOneByCode($data->code);
            }
            return $this->json($contrat, 200, [], ['groups' => ['gcontract']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gcontract']]);
        }
        return $this->json($contrat, 200, [], ['groups' => ['contract', 'photo']]);
    }

    /**
     * @Route("/new", name="new_grouped_contract", methods={"POST"},
     * options={"description"="Ajouter un nouveau contrat groupé", "permission"="CONTRACT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $contract = $this->contractManager->create($data, $agency);
            $response = (new JsonHelper($contract, 'Le contrat ' . $contract->getLibelle() . ' a été ajouté avec succès. Une facture d\'entrée a été générée.', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gcontract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gcontract', 'photo']]);
    }

    /**
     * @Route("/signed", name="signed_grouped_contract", methods={"POST"},
     * options={"description"="Ajouter le contrat groupé signé", "permission"="CONTRACT:SIGNED"})
     */
    public function signed(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $signed = $this->contractManager->signed($data);
            $response = (new JsonHelper($signed, 'Le contrat signé a été ajouté avec succès. Une facture d\'entrée a été générée.', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['signed-file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['signed-file', 'photo']]);
    }

    /**
     * @Route("/dash/viewer", name="grouped_contract_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="CONTRACT:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $contracts = $this->contractRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($contracts, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gcontract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gcontract', 'file', 'folder']]);
    }


    /**
     * @Route("/{contract}/edit", name="edit_grouped_contract", methods={"POST"},
     * options={"description"="Modifier un contrat groupé", "permission"="CONTRACT:EDIT"})
     */
    public function edit(Request $request, $contract)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $contract = $this->contractManager->update($data, $contract, $agency);
            $response = (new JsonHelper($contract, 'Le contrat ' . $contract->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gcontract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gcontract', 'photo']]);
    }

    /**
     * @Route("/activate", name="activate_grouped_contract_tenant", methods={"POST"},
     * options={"description"="Activation d'un contrat groupé", "permission"="CONTRACT:ACTIVATE"})
     */
    public function activate(Request $request)
    {
        $data = \json_decode($request->getContent());
      
        try {
          
             $contract = $this->contractManager->activate($data);
            $response = (new JsonHelper($contract, 'Contrat activé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['gcontract', 'photo']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gcontract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gcontract', 'photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_grouped_contract", methods={"DELETE", "POST"},
     * options={"description"="Supprimer un contrat groupé", "permission"="CONTRACT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $contract = $this->contractManager->delete($uuid);
            $response = (new JsonHelper($contract, 'Le contrat a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['gcontract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['gcontract', 'photo']]);
    }
}
