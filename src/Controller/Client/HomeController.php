<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\HomeManager;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\TaskRepository;
use App\Repository\Client\TaskLinkRepository;
use App\Repository\Client\BuildingRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/home")
 */
class HomeController extends AbstractController
{
    private $homeManager;
    private $taskRepository;
    private $homeRepository;
    private $taskLinkRepository;
    private $buildingRepository;
    private $promotionRepository;
    public function __construct(
        HomeManager $homeManager,
        HomeRepository $homeRepository,
        TaskRepository $taskRepository,
        BuildingRepository $buildingRepository,
        TaskLinkRepository $taskLinkRepository,
        PromotionRepository $promotionRepository
    ) {
        $this->homeManager = $homeManager;
        $this->taskRepository = $taskRepository;
        $this->homeRepository = $homeRepository;
        $this->taskLinkRepository = $taskLinkRepository;
        $this->buildingRepository = $buildingRepository;
        $this->promotionRepository = $promotionRepository;
    } 

    /**
    * @Route("/", name="index_home", methods={"GET"},
    * options={"description"="Liste des maisons", "permission"="HOME:LIST"})
    */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $promotion = null;
        if (isset($data->promotion) && TypeVariable::is_not_null($data->promotion)) {
            $promotion = $this->promotionRepository->findOneByUuid($data->promotion);
        }
        $building = null;
        if (isset($data->building) && TypeVariable::is_not_null($data->building)) {
            $building = $this->buildingRepository->findOneByUuid($data->building);
        }
        if ($promotion) {
            $homes = $this->homeRepository->findHomeByPromotion($agency, $promotion, $data->type);            
            return $this->json($homes, 200, [], ['groups' => ['home','photo','file']]);
        }
        if ($building) {
            $homes = $this->homeRepository->findByBuilding($building);            
            return $this->json($homes, 200, [], ['groups' => ['home','photo','file']]);
        }
        $homes = $this->homeRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);        
        return $this->json($homes, 200, [], ['groups' => ['home','photo','file']]);
    }

    /**
     * @Route("/show", name="hom_show", methods={"GET"},
     * options={"description"="Details d'une maison", "permission"="HOME:LIST"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $home = $this->homeRepository->findOneByUuid($data->uuid);
            if (!$home) {
                $response = (new JsonHelper($home, 'maison introuvable', 'success', 422, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['home','photo','file']]);
            } else {
                $response = (new JsonHelper($home, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['home','photo','file']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home']]);
        }
        return $this->json($home, 200, [], ['groups' => ['home','photo']]);
    }

    /**
     * @Route("/new", name="new_home", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle maison", "permission"="HOME:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $home = $this->homeManager->create($data, $agency);
            $response = (new JsonHelper($home, 'Les maisons de la promotion '.$home[0]->getPromotion()->getLibelle().' ont été ajoutés avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home','photo','folder']]);
    }

    /**
    * @Route("/travaux", name="index_home_work", methods={"GET"},
    * options={"description"="Liste des tâches d'une maison", "permission"="HOME:TASK:LIST"})
    */
    public function travaux(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $home = null;
        if (isset($data->home) && TypeVariable::is_not_null($data->home)) {
            $home = $this->homeRepository->findOneByUuid($data->home);
        }      
        if ($home) {
            $tasks = $this->taskRepository->findBy(["agency"=>$agency, "home"=>$home],['numero' => 'ASC']);            
            return $this->json($tasks, 200, [], ['groups' => ['home']]);
        }       
        $tasks = $this->taskRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);        
        return $this->json($tasks, 200, [], ['groups' => ['home','photo','file']]);
    }

    /**
    * @Route("/liaison", name="index_home_task_link", methods={"GET"},
    * options={"description"="Liste des liaisons des taches d'une maison", "permission"="HOME:TASK:LINK:LIST"})
    */
    public function liaison(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $home = null;
        if (isset($data->home) && TypeVariable::is_not_null($data->home)) {
            $home = $this->homeRepository->findOneByUuid($data->home);
        }      
        
        if ($home) {
            $links = $this->taskLinkRepository->findBy(["agency"=>$agency, "home"=>$home],['id' => 'ASC']);                     
            return $this->json($links, 200, [], ['groups' => ['home']]);
        }     

        $links = $this->taskLinkRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);        
        return $this->json($links, 200, [], ['groups' => ['home','photo','file']]);
    }


    /**
     * @Route("/{home}/edit", name="edit_home", methods={"POST"}, 
     * options={"description"="Modifier une maison", "permission"="HOME:EDIT"})
     */
    public function edit(Request $request, $home)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $home = $this->homeManager->update($data, $home, $agency);
            $response = (new JsonHelper($home, 'La maison Lot N°'.$home->getLot().' modifier avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home','photo','folder']]);
    }

    /**
     * @Route("/{home}/delete", name="delete_home", methods={"DELETE"}, 
     * options={"description"="Supprimer une maison", "permission"="HOME:DELETE"})
     */
    public function delete($home)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $home = $this->homeManager->delete($home, $agency);
            $response = (new JsonHelper($home, 'Supprimé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['home','photo','foder']]);
    }
}