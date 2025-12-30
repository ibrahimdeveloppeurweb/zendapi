<?php

namespace App\Controller\Provider;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Provider\ProviderContractManager;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Provider\ProviderContractRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/providercontract")
 */
class ProviderContractController extends AbstractController
{
    private $providerContractRepository;
    private $trusteeRepository;
    private $providerContractManager;
    private $contraintManager;
    private $providerRepository;
    public function __construct(
        ProviderContractRepository $providerContractRepository,
        TrusteeRepository $trusteeRepository,
        ProviderContractManager $providerContractManager,
        ContraintManager $contraintManager,
        ProviderRepository $providerRepository
    ) {
        $this->providerContractRepository = $providerContractRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->providerContractManager = $providerContractManager;
        $this->contraintManager = $contraintManager;
        $this->providerRepository = $providerRepository;
    }

    /**
     * @Route("/", name="index_provider_contract", methods={"GET"},
     * options={"description"="Liste des contrats tiers (Prestataire, Fournisseur)", "permission"="PROVIDER:CONTRACT:LIST"})
     */
    public function index(Request $request)
    {
        $providerContracts = [];
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $provider = null;
        $etat = null;
        
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));


            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && (isset($data->type) && TypeVariable::is_not_null($data->type))) {
                $provider = $this->providerRepository->findOneByUuid($data->uuid);
            }

            if (isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
                $etat = $data->etat;
            }

            if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic != '' && $data->syndic != null && $data->syndic != 'null') {
                $trustee = $this->trusteeRepository
                    ->findOneByUuid($data->syndic);
            }

            if ($provider && $etat) {
                $invoiceCos = $this->providerContractRepository->findBy(['agency' => $agency, 'provider' => $provider, 'etat' => $etat], ['id' => 'DESC']);
                return $this->json($invoiceCos, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
            }
    
            if ($provider) {
                $invoiceCos = $this->providerContractRepository->findBy(['agency' => $agency, 'provider' => $provider], ['id' => 'DESC']);
                return $this->json($invoiceCos, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
            }
    
            if ($etat) {
                $invoiceCos = $this->providerContractRepository->findBy(['agency' => $agency, 'etat' => $etat], ['id' => 'DESC']);
                return $this->json($invoiceCos, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
            }

            if ($trustee) {
                $providerContracts = $this->providerContractRepository->findBy(['agency' => $agency, 'trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($providerContracts, 200, [], ['groups' => ['default', 'providerC', 'file', 'folder', 'photo', 'default']]);
            }

            $providerContracts = $this->providerContractRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['providerC']]);
        }
        return $this->json($providerContracts, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/show", name="provider_contract_show", methods={"GET"},
     * options={"description"="Details d'un contrat tiers (Prestataire, Fournisseur)", "permission"="PROVIDER:CONTRACT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $providerContract = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $providerContract = $this->providerContractRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['providerC', 'default']]);
        }
        return $this->json($providerContract, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/new", name="new_provider_contract", methods={"POST"},
     * options={"description"="Ajouter un nouveau contrat tiers (Prestataire, Fournisseur)", "permission"="PROVIDER:CONTRACT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $providerContract = $this->providerContractManager->create($data, AgencyHelper::agency($this->getUser()));
            $response = (new JsonHelper($providerContract, 'Contrat ' . $providerContract->getLibelle() . ' ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['providerC', 'default']],);
        }
        return $this->json($response, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_provider_contract", methods={"POST"},
     * options={"description"="Modifier un contrat tiers (Prestataire, Fournisseur)", "permission"="PROVIDER:CONTRACT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $providerContract = $this->providerContractManager->update($data, $uuid);
            $response = (new JsonHelper($providerContract, 'Le contrat' . $providerContract->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['providerC', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{providerContract}/delete", name="delete_provider_contract", methods={"DELETE"},
     * options={"description"="Supprimer un contrat tiers (Prestataire, Fournisseur)", "permission"="PROVIDER:CONTRACT:DELETE"})
     */
    public function delete($providerContract)
    {
        try {
            $providerContract = $this->providerContractManager->delete($providerContract);
            $response = (new JsonHelper($providerContract, 'Contrat supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['providerC', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['providerC', 'default']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_provider_contrat", methods={"POST"}, 
     * options={"description"="Validation d'un contrat tiers (Prestataire, Fournisseur)", "permission"="PROVIDER:CONTRACT:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $providerContract = $this->providerContractManager->validate($uuid);
            $response = (new JsonHelper($providerContract, 'Contrat validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['providerC', 'default']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['providerC', 'file', 'folder', 'default']]);
        }
    }
}