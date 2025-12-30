<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\BuildingManager;
use App\Repository\Client\BuildingRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/building")
 */
class BuildingController extends AbstractController
{
    private $buildingManager;
    private $buildingRepository;
    private $promotionRepository;
    public function __construct(
        BuildingManager $buildingManager,
        BuildingRepository $buildingRepository,
        PromotionRepository $promotionRepository
    ) {
        $this->buildingManager = $buildingManager;
        $this->buildingRepository = $buildingRepository;
        $this->promotionRepository = $promotionRepository;
    }

    /**
     * @Route("/", name="index_building", methods={"GET"},
     * options={"description"="Liste des bâtiments", "permission"="BUILDING:LIST"})
     */
    public function index(Request $request)
    {
        $buildings = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $promotion = null;
            if (isset($data->promotion) && TypeVariable::is_not_null($data->promotion)) {
                $promotion = $this->promotionRepository->findOneByUuid($data->promotion);
            }
            if($promotion){
                $buildings = $this->buildingRepository->findBuildingByPromotion($agency,$promotion);
                return $this->json($buildings, 200, [], ['groups' => ['building']]);
            }
            $buildings = $this->buildingRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
            return $this->json($buildings, 200, [], ['groups' => ['building']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['building']]);
        }
        return $this->json($buildings, 200, [], ['groups' => ['building']]);
    }

    /**
     * @Route("/new", name="new_building", methods={"POST"},
     * options={"description"="Ajouter un nouveau bâtiment", "permission"="BUILDING:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $building = $this->buildingManager->create($data, $agency);
            $response = (new JsonHelper($building, 'Le bâtiment ' . $building->getLibelle() . ' a été ajouté avec succès.', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['building']]);
        }
        return $this->json($response, 200, [], ['groups' => ['building']]);
    }

    /**
     * @Route("/{building}/edit", name="edit_building", methods={"POST"},
     * options={"description"="Modifier un bâtiment", "permission"="BUILDING:EDIT"})
     */
    public function edit(Request $request, $building)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $building = $this->buildingManager->update($data, $building, $agency);
            $response = (new JsonHelper($building, 'Le bâtiment ' . $building->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['building']]);
        }
        return $this->json($response, 200, [], ['groups' => ['building']]);
    }

    /**
     * @Route("/show", name="show_building", methods={"GET"}, 
     * options={"description"="Détails d'un bâtiment", "permission"="BUILDING:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $building = null;
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $building = $this->buildingRepository->findOneByUuid($data->uuid);
            }
            $response = (new JsonHelper($building, null, 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['building']]);
        }
        return $this->json($response, 200, [], ['groups' => ['building']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_building", methods={"DELETE"},
     * options={"description"="Supprimer un bâtiment", "permission"="BUILDING:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $building = $this->buildingManager->delete($uuid);
            $response = (new JsonHelper($building, 'Le bâtiment a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['building']]);
        }
        return $this->json($response, 200, [], ['groups' => ['building']]);
    }
}