<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Manager\Admin\AgencyManager;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/agency")
 */
class AgencyController extends AbstractController
{
    private $agencyManager;
    private $agencyRepository;
    public function __construct(
        AgencyRepository $agencyRepository,
        AgencyManager $agencyManager
    ) {
        $this->agencyRepository = $agencyRepository;
        $this->agencyManager = $agencyManager;
    }

    /**
     * @Route("/", name="index_agency", methods={"GET"}, 
     * options={"description"="Liste des agences", "permission"="AGENCY:LIST"})
     */
    public function index()
    {
        $agencys = $this->agencyRepository->findBy([], ['createdAt' => 'DESC'], 10);
        return $this->json($agencys, 200, [], ['groups' => ['agency:list', 'file', 'folder']]);
    }

    /**
     * @Route("/show", name="show_agency", methods={"GET"},
     * options={"description"="Détails d'une agence", "permission"="AGENCY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = null;
            if (isset($data->code) && TypeVariable::is_not_null($data->code)) {
                $agency = $this->agencyRepository->findOneByCode($data->code);
            } else if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $agency = $this->agencyRepository->findOneByUuid($data->uuid);
            }
            return $this->json($agency, 200, [], ['groups' => ['agency', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($agency, 200, [], ['groups' => ['agency', 'photo']]);
    }

    /**
     * @Route("/new", name="new_agency", methods={"POST"}, 
     * options={"description"="Ajouter une agence", "permission"="AGENCY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyManager->create($data);
            $response = (new JsonHelper($agency, 'L\'agence ' . $agency->getNom() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }

    /**
     * @Route("/{agency}/edit", name="edit_agency", methods={"POST"}, 
     * options={"description"="Modifier une agence", "permission"="AGENCY:EDIT"})
     */
    public function edit(Request $request, $agency)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyManager->update($agency, $data);
            $response = (new JsonHelper($agency, 'Agence' . $agency->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }

        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/{uuid}/{etat}", name="activate_agency", methods={"POST"}, 
     * options={"description"="Activation et suspenssion d'une agence", "permission"="AGENCY:ACTIVATE"})
     */
    public function activate($uuid, $etat)
    {
        try {
            $agency = $this->agencyManager->activate($uuid, $etat);
            $response = (new JsonHelper($agency, $agency->getNom() . $agency->getEtat() === Agency::ETAT['ACTIF'] ? ' activé' : 'suspendu ' . ' avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['agency']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/{agency}/delete", name="delete_agency", methods={"DELETE"},
     * options={"description"="Supprimer une agence", "permission"="AGENCY:DELETE"})
     */
    public function delete($agency)
    {
        try {
            $agency = $this->agencyManager->delete($agency);
            $response = (new JsonHelper(null, 'L\'agence a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }
}
