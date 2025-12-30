<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\PenalityManager;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Client\PenalityRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/penality")
 */
class PenalityController extends AbstractController
{
    private $penalityRepository;
    private $tenantRepository;
    private $penalityManager;
    private $contractRepository;
    public function __construct(
        PenalityRepository $penalityRepository,
        TenantRepository $tenantRepository,
        PenalityManager $penalityManager,
        ContractRepository $contractRepository
    ) {
        $this->penalityRepository = $penalityRepository;
        $this->tenantRepository = $tenantRepository;
        $this->penalityManager = $penalityManager;
        $this->contractRepository = $contractRepository;
    }

    /**
     * @Route("/", name="index_penality", methods={"GET"},
     * options={"description"="Liste des penalites", "permission"="PENALITY:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenant = null;
        $contract = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }
        if ($tenant) {
            $penalities = $this->penalityRepository->findByTenant($tenant, $agency, $this->getUser());
            return $this->json($penalities, 200, [], ['groups' => ['penality']]);
        }
        if (isset($data->contract) && TypeVariable::is_not_null($data->contract)) {
            $contract = $this->contractRepository->findOneByUuid($data->contract);
        }

        if ($contract) {
            $penalities = $this->penalityRepository->findByContract($contract, $agency, $this->getUser());
            return $this->json($penalities, 200, [], ['groups' => ['penality']]);
        }
        // $penalities = $this->penalityRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        $penalities = $this->penalityRepository->findByAttribution($this->getUser(), $data, $agency, $tenant, $contract);
        return $this->json($penalities, 200, [], ['groups' => ['penality']]);
    }

    /**
     * @Route("/cron", name="cron_penality", methods={"GET"},
     * options={"description"="Générer manuellement les pénalités"})
     */
    public function cron()
    {
        $plateforme = exec('whoami');
        system('cd /home/'.$plateforme.'/public_html && php bin/console zenapi:generate:penality');
    }

    /**
     * @Route("/new", name="new_penality", methods={"POST"},
     * options={"description"="Ajouter une nouvelle pénalité", "permission"="PENALITY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $penality = $this->penalityManager->create($data, $agency);
            $response = (new JsonHelper($penality, 'Ajouter avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['penality']]);
        }
        return $this->json($response, 200, [], ['groups' => ['penality']]);
    }

    /**
     * @Route("/{penality}/delete", name="delete_penality", methods={"DELETE"},
     * options={"description"="Supprimer une pénalité", "permission"="PENALITY:DELETE"})
     */
    public function delete($penality)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $penality = $this->penalityManager->delete($penality, $agency);
            $response = (new JsonHelper($penality, 'Supprimer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['penality']]);
        }
        return $this->json($response, 200, [], ['groups' => ['penality']]);
    }
}
