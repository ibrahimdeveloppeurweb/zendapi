<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\DayManager;
use App\Repository\Client\DayRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/day")
 */
class DayController extends AbstractController
{
    private $dayManager;
    private $dayRepository;
    private $treasuryRepository;
    public function __construct(
        DayManager $dayManager,
        DayRepository $dayRepository,
        TreasuryRepository $treasuryRepository
    )
    {
        $this->dayManager = $dayManager;
        $this->dayRepository = $dayRepository;  
        $this->treasuryRepository = $treasuryRepository;
    }

    /**
     * @Route("/", name="index_day", methods={"GET"}, 
     * options={"description"="Liste des journées", "permission"="DAY:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        
        $treasury = null;
        $days = [];
        if (isset($data->treasury) && TypeVariable::is_not_null($data->treasury))
            $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        
        if ($treasury) 
            $days = $this->dayRepository->findBy(['agency' => $agency, 'treasury' => $treasury], ['createdAt' => 'DESC']);
            return $this->json($days, 200, [], ['groups' => ['day']]);
        
        $days = $this->dayRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($days, 200, [], ['groups' => ['day']]);
    }

    /**
     * @Route("/new", name="new_day", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle journée", "permission"="DAY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $day = $this->dayManager->create($data, $agency);
            $response = (new JsonHelper($day, 'Ajout de journée enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['day','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['day','default']]);
    }

    /**
     * @Route("/{uuid}/end", name="end_day", methods={"POST"}, 
     * options={"description"="Clourer une journée", "permission"="DAY:END"})
     */
    public function end($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $day = $this->dayManager->end($uuid, $agency);
            $response = (new JsonHelper($day, 'Cloture de journée enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['day','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['day','default']]);
    }
}