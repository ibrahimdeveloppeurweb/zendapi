<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\EtapeTraitementManager;
use App\Repository\Client\EtapeTraitementRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/etape/traitement")
 */
class EtapeTraitementController extends AbstractController
{
    private $etapeTraitementRepository;
    private $etapeTraitementManager;
    private $contraintManager;
    public function __construct(
        EtapeTraitementManager $etapeTraitementManager,
        ContraintManager $contraintManager,
        EtapeTraitementRepository $etapeTraitementRepository
    ) {
        $this->etapeTraitementManager = $etapeTraitementManager;
        $this->etapeTraitementRepository = $etapeTraitementRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_etape_traitement", methods={"GET"},
     * options={"description"="Liste des etapes traitements", "permission"="ETAPE:TRAITEMENT:LIST"})
     */
    public function index()
    {

        $etapes = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $etapes = $this->etapeTraitementRepository->findBy(['agency' => $agency], ['id' => 'DESC']);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['etapeT']]);
        }
        return $this->json($etapes, 200, [], ['groups' => ['default', 'etapeT']]);
    }

    /**
     * @Route("/{uuid}/show", name="show_etape_traitement", methods={"GET"},
     * options={"description"="Détails d'une etape traitement", "permission"="ETAPE:TRAITEMENT:SHOW"})
     */
    public function show($uuid)
    {
        $etape = $this->etapeTraitementRepository->findOneByUuid($uuid);
        if (!$etape) {
            $response = (new JsonHelper($etape, 'Etape de traitement introuvable', 'success', 422, []))->serialize();
            return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['etapeT']]);
        } else {
            $response = (new JsonHelper($etape, null, 'success', 200, []))->serialize();
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'etapeT']]);
    }

    /**
     * @Route("/new", name="new_etape_traitement", methods={"POST"},
     * options={"description"="Ajouter une nouvelle etape de traitement", "permission"="ETAPE:TRAITEMENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $etape = $this->etapeTraitementManager->create($data, $agency);
            $response = (new JsonHelper($etape, 'Etape de traitement ' . $etape->getLibelle() . ' ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['etapeT']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'etapeT']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_etape_traitement", methods={"POST"},
     * options={"description"="Modifier une etape de traitement", "permission"="ETAPE:TRAITEMENT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $etape = $this->etapeTraitementManager->update($data ,$uuid,$agency);
            $response = (new JsonHelper($etape, 'La etape de traitement' . $etape->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', 'etapeT']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'etapeT']]);
    }

    /**
     * @Route("/{etape}/delete", name="delete_etape_traitement", methods={"DELETE"},
     * options={"description"="Supprimer une etape de traitement", "permission"="ETAPE:TRAITEMENT:DELETE"})
     */
    public function delete($etape)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $etape = $this->etapeTraitementManager->delete($etape);
            $response = (new JsonHelper(null, 'La catégorie a  été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', 'etapeT']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default', 'etapeT']]);
    }
}
