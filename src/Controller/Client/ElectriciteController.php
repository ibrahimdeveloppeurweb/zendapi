<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Manager\Client\ElectriciteManager;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ElectriciteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/electricite")
 */
class ElectriciteController extends AbstractController
{
    private $tenantRepository;
    private $electriciteManager;
    private $contractRepository;
    private $electriciteRepository;
    public function __construct(
        TenantRepository $tenantRepository,
        ContractRepository $contractRepository,
        ElectriciteManager $electriciteManager,
        ElectriciteRepository $electriciteRepository
    ) {
        $this->tenantRepository = $tenantRepository;
        $this->contractRepository = $contractRepository;
        $this->electriciteManager = $electriciteManager;
        $this->electriciteRepository = $electriciteRepository;
    }

    /**
     * @Route("/", name="index_electricite", methods={"GET"},
     * options={"description"="Liste des loyers", "permission"="ELECTRICITE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenant = null;
        $contract = null;
        $electricites = [];
        $agency = AgencyHelper::agency($this->getUser());
        // if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)){
        //     $tenant = $this->tenantRepository->findOneByUuid($data->tenant); 
        // }

        // if (isset($data->contract) && TypeVariable::is_not_null($data->contract)){
        //     $contract = $this->contractRepository->findOneByUuid($data->contract);
        // }
        
        // if ($tenant){
        //     $electricites = $this->electriciteRepository->findByTenant($tenant, $agency, null, $this->getUser());
        //     return $this->json($electricites, 200, [], ['groups' => ['electricite']]);
        // }
        
        // if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $tenant){
        //     $electricites = $this->electriciteRepository->findByTenant($tenant, $agency, $data->etat, $this->getUser());
        //     return $this->json($electricites, 200, [], ['groups' => ['electricite']]);
        // }
        
        // if ($contract){
        //     $electricites = $this->electriciteRepository->findBy(['agency' => $agency, 'contract' => $contract], ['date' => 'DESC'], 30);
        //     return $this->json($electricites, 200, [], ['groups' => ['electricite']]);
        // }

        $electricites = $this->electriciteRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        // $electricites = $this->electriciteRepository->findByAttribution($this->getUser(), $data, $agency, $tenant, $contract);
        return $this->json($electricites, 200, [], ['groups' => ['electricite']]);
    }

    /**
     * @Route("/show", name="show_electricite", methods={"GET"},
     * options={"description"="Détails d'un loyer", "permission"="ELECTRICITE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $electricite = null;
        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
            $electricite = $this->electriciteRepository->findOneByUuid($data->uuid);
        }
        return $this->json($electricite, 200, [], ['groups' => ['electricite']]);
    }

    /**
     * @Route("/new", name="new_electricite", methods={"POST"}, 
     * options={"description"="Ajouter les consommation d'electricite", "permission"="ELECTRICITE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $electricite = $this->electriciteManager->create($content, $agency);
            $response = (new JsonHelper($electricite, "Consommation d’électricité a été ajouté avec succès", 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['electricite', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['electricite', 'file', 'folder']]);
    }

    /**
     * @Route("/{id}/edit", name="edit_electricite", methods={"POST"}, 
     * options={"description"="Modifier les consommation d'electricite", "permission"="ELECTRICITE:EDIT"})
     */
    public function edit(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $electricite = $this->electriciteManager->update($content, $agency);
            $response = (new JsonHelper($electricite, "Consommation d’électricité a été Modifiée avec succès", 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['electricite', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['electricite', 'file', 'folder']]);
    }

}