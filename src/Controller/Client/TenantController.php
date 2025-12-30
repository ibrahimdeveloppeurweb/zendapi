<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TenantManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/tenant")
 */
class TenantController extends AbstractController
{
    private $tenantManager;
    private $userRepository;
    private $contraintManager;
    private $tenantRepository;
    private $ownerRepository;
    public function __construct(
        TenantManager $tenantManager,
        UserRepository $userRepository,
        ContraintManager $contraintManager,
        TenantRepository $tenantRepository,
        OwnerRepository $ownerRepository
    ) {
        $this->tenantManager = $tenantManager;
        $this->userRepository = $userRepository;
        $this->contraintManager = $contraintManager;
        $this->tenantRepository = $tenantRepository;
        $this->ownerRepository = $ownerRepository;
    }

    /**
     * @Route("/", name="tenant_index", methods={"GET"},
     * options={"description"="Liste des locataires", "permission"="TENANT:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenants = [];
        $owner = null;
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            if (isset($data->ownerUuid) && TypeVariable::is_not_null($data->ownerUuid)) {
                $owner = $this->ownerRepository->findOneByUuid($data->ownerUuid);
                // if($owner){
                //     $tenants = $this->tenantRepository->findAllTenantByOwner($owner, $agency);
                // }
            }
            if (isset($data->type) && TypeVariable::is_not_null($data->type)) {
               
                if ($data->type === 'ENTREE' || $data->type === 'LOYER' || $data->type === 'PENALITY' || $data->type === 'ARCHIVE' ||$data->type === 'NON_ARCHIVE' ) {
                    $res = $this->tenantRepository->findAllTenant($data, $agency);
                  
                }
            }

            // $res = $this->tenantRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
            $res = $this->tenantRepository->findByAttribution($this->getUser(), $data, $agency, $owner);
            // $tenants = $this->tenantManager->withoutOnlyOutdatedContracts($res);

            $tenants = $res;

        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tenant']]);
        }
        return $this->json($tenants, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
    }

    /**
     * @Route("/filter", name="tenant_filter", methods={"GET"},
     * options={"description"="Liste des locataires pour le filtre", "permission"="TENANT:LIST:FILTER"})
     */
    public function filter(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $this->contraintManager->actif($agency);
        $tenants = $this->tenantRepository->findByAgency($agency);
        return $this->json($tenants, 200, [], ['groups' => ['filter']]);
    }

    /**
     * @Route("/show", name="tenant_show", methods={"GET"},
     * options={"description"="Details d'un locataire", "permission"="TENANT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenant = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $tenant = $this->tenantRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $tenant = $user->getTenant();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tenant']]);
        }
        return $this->json($tenant, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_tenant_new_new", methods={"POST"}, 
     * options={"description"="Créer un locataire", "permission"="TENANT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $tenant = $this->tenantManager->create($content, $agency, null);
            $response = (new JsonHelper($tenant, 'Locataire ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tenant', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
    }

     /**
     * @Route("/convertir", name="convertir_prospect_tenant", methods={"POST"}, 
     * options={"description"="convertir un prospect en client", "permission"="PROSPECT:CONVERTIR:TENANT"})
     */
    public function convertir(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $prospect = $this->tenantManager->convertir($content, $agency, null);
            $response = (new JsonHelper($prospect, 'le prospect '.$prospect->getNom().' a été convertir avec succès en locataire', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/dash/viewer", name="tenant_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="TENANT:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $tenants = $this->tenantRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($tenants, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tenant', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
    }


    /**
     * @Route("/{tenant}/edit", name="edit_tenant", methods={"POST"},
     * options={"description"="Modifier un locataire", "permission"="TENANT:EDIT"})
     */
    public function edit(Request $request, $tenant)
    {
        try {
            $data = json_decode($request->getContent());
            $tenant = $this->tenantManager->update($data, $tenant);
            $response = (new JsonHelper($tenant, 'Locataire ' . $tenant->getNom() . ' modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
        }
    }

    /**
     * @Route("/{tenant}/delete", name="delete_tenant", methods={"DELETE"},
     * options={"description"="Supprimer un locataire", "permission"="TENANT:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $agency = AgencyHelper::agency($this->getUser());
        $check = $this->tenantRepository->findOneBy(['agency' => $agency, 'uuid' => $data->tenant]);
        try {
            $nom = $check ? $check->getNom() : '';
            $this->tenantManager->delete($data->tenant, $agency);
            $response = (new JsonHelper(null, 'Le locataire ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
