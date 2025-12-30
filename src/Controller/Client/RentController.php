<?php

namespace App\Controller\Client;

use App\Repository\Client\GroupedContractRepository;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Entity\Client\Invoice;
use App\Exception\ExceptionApi;
use App\Manager\Client\RentManager;
use App\Repository\Client\RentRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/rent")
 */
class RentController extends AbstractController
{
    private $printer;
    private $rentManager;
    private $rentRepository;
    private $tenantRepository;
    private $contractRepository;
    private $groupedContractRepository;
    public function __construct(
        Printer $printer,
        RentManager $rentManager,
        RentRepository $rentRepository,
        TenantRepository $tenantRepository,
        ContractRepository $contractRepository,
        GroupedContractRepository $groupedContractRepository
    ) {
        $this->printer = $printer;
        $this->rentManager = $rentManager;
        $this->rentRepository = $rentRepository;
        $this->tenantRepository = $tenantRepository;
        $this->contractRepository = $contractRepository;
        $this->groupedContractRepository = $groupedContractRepository;
    }

    /**
     * @Route("/", name="index_rent", methods={"GET"},
     * options={"description"="Liste des loyers", "permission"="RENT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenant = null;
        $contract = null;
        $rents = [];
        $groupedContract = null;
        
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)){
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant); 
        }

        if (isset($data->contract) && TypeVariable::is_not_null($data->contract)){
            $contract = $this->contractRepository->findOneByUuid($data->contract);
            $groupedContract = !$contract ? $this->groupedContractRepository->findOneByUuid($data->contract) : null;
        }

        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant) && isset($data->contract) && TypeVariable::is_not_null($data->contract)) {
            if ($contract) {
                $rents = $this->rentRepository->findByAttribution($this->getUser(), $data, $agency, $tenant, $contract);
            }
            if ($groupedContract) {
                $rents = $this->rentRepository->findByAttributionGrouped($this->getUser(), $data, $agency, $tenant, $groupedContract);
            }
            
            return $this->json($rents, 200, [], ['groups' => ['rent']]);
        }

        if ($tenant){
            $rents = $this->rentRepository->findByTenant($tenant, $agency, null, $this->getUser());
            return $this->json($rents, 200, [], ['groups' => ['rent']]);
        }
        
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat) && $tenant){
            $rents = $this->rentRepository->findByTenant($tenant, $agency, $data->etat, $this->getUser());
            return $this->json($rents, 200, [], ['groups' => ['rent']]);
        }
        
        // if ($contract){
        //     $rents = $this->rentRepository->findBy(['agency' => $agency, 'contract' => $contract], ['date' => 'DESC'], 30);
        //     return $this->json($rents, 200, [], ['groups' => ['rent']]);
        // }

        // $rents = $this->rentRepository->findBy(['agency' => $agency], ['date' => 'DESC'], 30);
       
        $rents = $this->rentRepository->findByAttribution($this->getUser(), $data, $agency, $tenant, $contract);
        return $this->json($rents, 200, [], ['groups' => ['rent']]);
    }

    /**
     * @Route("/show", name="show_rent", methods={"GET"},
     * options={"description"="Détails d'un loyer", "permission"="RENT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $rent = null;
        try {
            $contract = null;
            $agency = AgencyHelper::agency($this->getUser());
            $date = (isset($data->mois) && !empty($data->mois) && TypeVariable::is_not_null($data->mois)) ? new \DateTime($data->mois): null;
            if ($date) {
                if (isset($data->contract) && TypeVariable::is_not_null($data->contract)){
                    $contract = $this->contractRepository->findOneByUuid($data->contract);
                }
                
                $rent = $this->rentManager->checkRentExist($date, $contract, $agency);
                return $this->json($rent, 200, [], ['groups' => ['rent']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rent']]);
        }
        
        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
            $rent = $this->rentRepository->findOneByUuid($data->uuid);
        }
        
        return $this->json($rent, 200, [], ['groups' => ['rent']]);
    }

    /**
     * @Route("/new", name="new_rent", methods={"POST"},
     * options={"description"="Ajouter une nouveau loyer", "permission"="RENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $rent = $this->rentManager->create($data, $agency, Invoice::MODE['MANUEL']);
            $response = (new JsonHelper($rent, 'Ajouter avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rent']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rent']]);
    }

    /**
     * @Route("/associe", name="associe_rent", methods={"POST"},
     * options={"description"="impression associe de loyer", "permission"="RENT:ASSOCIE"})
     */
    public function associe(Request $request): Response
    {
        // Lire les données JSON depuis le corps de la requête
        $data = json_decode($request->getContent(), true);

        $html = $this->renderView('printer/client/rent/associe.html.twig', [
            'title' => "QUITTANCE ASSOCIATIF DE LOYER",
            // 'rents' => $rents,
            // 'setting' => $setting,
            // 'contract' => $contract
        ]);
        dd($html);
        $print = $this->printer->pageA4($html, false, null, 'portrait', 'blob');
        // Retourner la réponse HTML
        return new Response($print, Response::HTTP_OK, ['Content-Type' => 'application/pdf']);
    }

    /**
     * @Route("/{rent}/delete", name="delete_rent", methods={"DELETE"},
     * options={"description"="Supprimer un loyer", "permission"="RENT:DELETE"})
     */
    public function delete($rent)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->rentManager->delete($rent, $agency);
            $response = (new JsonHelper(null, 'Supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rent']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rent']]);
    }
}
