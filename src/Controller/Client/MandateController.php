<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\MandateManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\MandateRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/mandate")
 */
class MandateController extends AbstractController
{
    private $mandateRepository;
    private $ownerRepository;
    private $houseRepository;
    private $mandateManager;
    private $em;

    public function __construct(
        MandateRepository $mandateRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        MandateManager $mandateManager,
        EntityManagerInterface $em
    ) {
        $this->mandateRepository = $mandateRepository;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->mandateManager = $mandateManager;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_mandate", methods={"GET"},
     * options={"description"="Liste des mandats", "permission"="MANDATE:LIST"},)
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $owner = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
        }
        if ($owner) {
            $mandates = $this->mandateRepository->findByOwner($agency, $owner);
            return $this->json($mandates, 200, [], ['groups' => ['mandate', 'file', 'folder']]);
        }
        // if ($owner && TypeVariable::is_not_null($data->etat)) {
        //     $houses = $this->houseRepository->findBy(['agency' => $agency, 'owner' => $owner], ['createdAt' => 'DESC'], 30);
        //     $mandates = $this->mandateRepository->findBy(['agency' => $agency, 'house' => $houses, 'etat' => $data->etat,], ['createdAt' => 'DESC'], 30);
        //     return $this->json($mandates, 200, [], ['groups' => ['mandate', 'file', 'folder']]);
        // }
        // $mandates = $this->mandateRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);

        $mandates = $this->mandateRepository->findByAttribution($this->getUser(), $agency, $owner, $data);
        return $this->json($mandates, 200, [], ['groups' => ['mandate', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="show_mandate", methods={"GET"},
     * options={"description"="Détails d'un mandat", "permission"="MANDATE:SHOW"})
     */
    public function show(Request $request)
    {

        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $mandate = $this->mandateRepository->findOneByUuid($data->uuid);
            if (!$mandate) {
                $response = (new JsonHelper($mandate, 'mandat introuvable', 'success', 422, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['mandate', 'data']]);
            } else {
                $response = (new JsonHelper($mandate, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['mandate', 'data']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate', 'data']]);
        }
        return $this->json($mandate, 200, [], ['groups' => ['mandate','photo', 'data']]);
    }

    /**
     * @Route("/new", name="new_mandate", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau mandat", "permission"="MANDATE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $mandate = $this->mandateManager->create($data, $agency);
            $response = (new JsonHelper($mandate, 'Le mandat N°' . $mandate->getCode() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate']]);
    }

    /**
     * @Route("/signed", name="signed_mandate", methods={"POST"},
     * options={"description"="Ajouter le mandat signé", "permission"="MANDAT:SIGNED"})
     */
    public function signed(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $signed = $this->mandateManager->signed($data);
            $response = (new JsonHelper($signed, 'Le mandat signé a été ajouté avec succès.', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['signed-file', 'photo', 'mandate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['signed-file', 'photo', 'mandate']]);
    }

    /**
     * @Route("/dash/viewer", name="mandate_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="MANDAT:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $mandates = $this->mandateRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($mandates, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate', 'file', 'folder']]);
    }


    /**
     * @Route("/{mandate}/edit", name="edit_mandate", methods={"POST"},
     * options={"description"="Modifier un mandat ", "permission"="MANDATE:EDIT"})
     */
    public function edit(Request $request, $mandate)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $mandate = $this->mandateManager->update($data, $mandate,$agency);
            $response = (new JsonHelper($mandate, 'Le mandat N°' . $mandate->getCode() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate']]);
    }

    /**
     * @Route("/validate", name="validate_mandate", methods={"POST"},
     * options={"description"="Valider un mandat", "permission"="MANDATE:VALIDATE"})
     */
    public function validate(Request $request)
    {   
        try {
            $data = \json_decode($request->getContent());
            $mandat = $this->mandateManager->validate($data);
            $response = (new JsonHelper($mandat, 'Mandat validé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_mandate", methods={"DELETE"},
     * options={"description"="Supprimer un mandat", "permission"="MANDATE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->mandateManager->delete($uuid);
            $response = (new JsonHelper(null, 'Mandat supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate']]);
    }
}
