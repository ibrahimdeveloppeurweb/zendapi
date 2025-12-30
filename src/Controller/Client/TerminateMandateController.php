<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Manager\Client\TerminateMandateManager;
use App\Repository\Client\TerminateMandateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/terminate/mandate")
 */
class TerminateMandateController extends AbstractController
{
    private $terminateMandateRepository;
    private $terminateMandateManager;
    public function __construct(
        TerminateMandateRepository $terminateMandateRepository,
        TerminateMandateManager $terminateMandateManager

    ) {
        $this->terminateMandateRepository = $terminateMandateRepository;
        $this->terminateMandateManager = $terminateMandateManager;
    }

    /**
     * @Route("/", name="index_terminate_mandate", methods={"GET"},
     * options={"description"="Liste des résiliations de mandat", "permission"="TERMINATE:MANDAT:LIST"})
     */
    public function index(Request $request)
    {
        $terminates = [];
        try {
            $data = \json_decode(json_encode($request->query->all()));
            $agency = AgencyHelper::agency($this->getUser());
            $owner = null;
            $house = null;
            // $terminates = $this->terminateMandateRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);

            $terminates = $this->terminateMandateRepository->findByAttribution($this->getUser(), $agency, $owner, $house, $data);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateM']]);
        }
        return $this->json($terminates, 200, [], ['groups' => ['terminateM']]);
    }

    /**
     * @Route("/show", name="terminate_mandate_show", methods={"GET"},
     * options={"description"="Details de la résiliation du mandat", "permission"="TERMINATE:MANDAT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $terminate = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $terminate = $this->terminateMandateRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateM']]);
        }
        return $this->json($terminate, 200, [], ['groups' => ['terminateM']]);
    }

    /**
     * @Route("/new", name="new_terminate_mandate", methods={"POST"},
     * options={"description"="Ajout d'une résiliation du mandat", "permission"="TERMINATE:MANDAT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $terminate = $this->terminateMandateManager->create($data, AgencyHelper::agency($this->getUser()));
            $response = (new JsonHelper($terminate, 'La résiliation ' . $terminate->getLibelle() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateM']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateM']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_terminate_mandate", methods={"POST"},
     * options={"description"="Modification de la résiliation du mandat", "permission"="TERMINATE:MANDAT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = json_decode($request->getContent());
            $terminate = $this->terminateMandateManager->update($data, $uuid, AgencyHelper::agency($this->getUser()));
            $response = (new JsonHelper($terminate, 'Le mandat' . $terminate->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateM']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateM', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_terminate_mandate", methods={"POST"},
     * options={"description"="Validation de la résiliation du mandat", "permission"="TERMINATE:MANDATE:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $terminate = $this->terminateMandateManager->validate($uuid);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper($terminate, 'Résiliation effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateM']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateM']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_terminate_mandate", methods={"DELETE"},
     * options={"description"="Supprimer la résiliation du mandat", "permission"="TERMINATE:MANDAT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->terminateMandateManager->delete($uuid);
            $response = (new JsonHelper(null, 'La résiliation a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateM']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateM']]);
    }
}
