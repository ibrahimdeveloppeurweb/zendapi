<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\LotManager;
use App\Repository\Client\IsletRepository;
use App\Repository\Client\LotRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/lot")
 */
class LotController extends AbstractController
{
    private $lotManager;
    private $lotRepository;
    private $isletRepository;
    private $subdivisionRepository;

    public function __construct(
        SubdivisionRepository $subdivisionRepository,
        IsletRepository $isletRepository,
        LotRepository $lotRepository,
        LotManager $lotManager
    ) {
        $this->subdivisionRepository = $subdivisionRepository;
        $this->isletRepository = $isletRepository;
        $this->lotRepository = $lotRepository;
        $this->lotManager = $lotManager;
    }

    /**
    * @Route("/", name="index_lot", methods={"GET"},
    * options={"description"="Liste des lots", "permission"="LOT:LIST"})
    */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $islet = null;
        $subdivision = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->subdivisonUuid) && TypeVariable::is_not_null($data->subdivisonUuid)) {
            $subdivision = $this->subdivisionRepository->findOneByUuid($data->subdivisonUuid);
        }
        if (isset($data->isletUuid) && TypeVariable::is_not_null($data->isletUuid)) {
            $islet = $this->isletRepository->findOneByUuid($data->isletUuid);
        }
        if ($subdivision) {
            $lots = $this->lotRepository->findLotByIlot($agency, $subdivision);
            return $this->json($lots, 200, [], ['groups' => ['lot', 'lot:c', 'data']]);
        }
        if ($islet) {
            $lots = $this->lotRepository->findByIslet($islet);
            return $this->json($lots, 200, [], ['groups' => ['lot', 'lot:c', 'data']]);
        }
        if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'LIST'){
            $lots = $this->lotRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        }else{
            $lots = $this->lotRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
        }
        return $this->json($lots, 200, [], ['groups' => ['lot','lot:c', 'data']]);
    }

    /**
    * @Route("/coords", name="index_coordonnees", methods={"GET"},
    * options={"description"="Liste des coordonnees des lots", "permission"="COORDONNEES:LIST"})
    */
    public function coordonnees(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $islet = null;
        $subdivision = null;
        $agency = AgencyHelper::agency($this->getUser());
        $array = [];
        if (isset($data->subdivisonUuid) && TypeVariable::is_not_null($data->subdivisonUuid)) {
            $subdivision = $this->subdivisionRepository->findOneByUuid($data->subdivisonUuid);
        }
        if (isset($data->isletUuid) && TypeVariable::is_not_null($data->isletUuid)) {
            $islet = $this->isletRepository->findOneByUuid($data->isletUuid);
        }
        if ($subdivision) {
            $lots = $this->lotRepository->findLotByIlot($agency, $subdivision);
            foreach ($lots as $key => $lot) {
                if (count($lot->getDatas()) > 0) { array_push($array, $lot); }
            }
            return $this->json($array, 200, [], ['groups' => ['lot', 'lot:c', 'data']]);
        }
        if ($islet) {
            $lots = $this->lotRepository->findByIslet($islet);
            foreach ($lots as $key => $lot) {
                if (count($lot->getDatas()) > 0) { array_push($array, $lot); }
            }
            return $this->json($array, 200, [], ['groups' => ['lot', 'lot:c', 'data']]);
        }
        $lots = $this->lotRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
        foreach ($lots as $key => $lot) {
            if (count($lot->getDatas()) > 0) { array_push($array, $lot); }
        }
        return $this->json($array, 200, [], ['groups' => ['lot','lot:c', 'data']]);
    }

    /**
     * @Route("/show", name="show_lot", methods={"GET"},
     * options={"description"="Détails d'un lot", "permission"="LOT:SHOW"})
     */
    public function show(Request $request)
    {

        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $lot = $this->lotRepository->findOneByUuid($data->uuid);
            if (!$lot) {
                $response = (new JsonHelper($lot, 'ilot introuvable', 'success', 422, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['lot', 'data']]);
            } else {
                $response = (new JsonHelper($lot, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['lot', 'data']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['lot', 'data']]);
        }
        return $this->json($lot, 200, [], ['groups' => ['lot','photo', 'data']]);
    }

    /**
     * @Route("/new", name="new_lot", methods={"POST"},
     * options={"description"="Ajouter un nouveau lot", "permission"="LOT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $lot = $this->lotManager->create($data, $agency);
            $response = (new JsonHelper($lot, 'Lot ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['lot']]);
        }
        return $this->json($response, 200, [], ['groups' => ['lot']]);
    }

    /**
     * @Route("/{lot}/edit", name="edit_lot", methods={"POST"},
     * options={"description"="Modifier un lot", "permission"="LOT:EDIT"})
     */
    public function edit(Request $request, $lot)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $lot = $this->lotManager->update($data, $lot, $agency);
            $response = (new JsonHelper($lot, 'Lot N°'.$lot->getNumero().' modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['lot']]);
        }
        return $this->json($response, 200, [], ['groups' => ['lot']]);
    }

    /**
     * @Route("/coordonnee", name="data_lot", methods={"POST"}, 
     * options={"description"="Ajouter les coordonnees geotechniques du lot", "permission"="LOT:DATA"})
     */
    public function data(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $lot = $this->lotManager->data($data, $agency);
            $response = (new JsonHelper($lot, 'Coordonnees ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['lot', 'data']]);
        }
        return $this->json($response, 200, [], ['groups' => ['lot', 'data']]);
    }

    /**
     * @Route("/{lot}/delete", name="delete_lot", methods={"DELETE"},
     * options={"description"="Supprimer un lot", "permission"="LOT:DELETE"})
     */
    public function delete($lot)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $lot = $this->lotManager->delete($lot, $agency);
            $response = (new JsonHelper($lot, 'Supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['lot']]);
        }
        return $this->json($response, 200, [], ['groups' => ['lot']]);
    }
}
