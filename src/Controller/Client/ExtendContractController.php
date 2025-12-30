<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ExtendContractManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ExtendContractRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/contract/extend")
 */
class ExtendContractController extends AbstractController
{
    private $extendManager;
    private $extendRepository;
    public function __construct(
        ExtendContractManager $extendManager,
        ExtendContractRepository $extendRepository
    ) {
        $this->extendManager = $extendManager;
        $this->extendRepository = $extendRepository;
    }

    /**
     * @Route("/", name="index_extend_contract", methods={"GET"},
     * options={"description"="Liste des prolongements contrat", "permission"="CONTRACT:EXTEND:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $extends = [];
        $extends = $this->extendRepository->findBy(["agency" => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($extends, 200, [], ['groups' => ['extend-contract', 'photo', 'folder']]);
    }

    /**
     * @Route("/show", name="show_extend_contract", methods={"GET"},
     * options={"description"="Details d'un prolongement contrat", "permission"="CONTRACT:EXTEND:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $contrat = $this->extendRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->code) && TypeVariable::is_not_null($data->code)) {
                $contrat = $this->extendRepository->findOneByCode($data->code);
            }
            return $this->json($contrat, 200, [], ['groups' => ['extend-contract']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['extend-contract']]);
        }
        return $this->json($contrat, 200, [], ['groups' => ['extend-contract', 'photo']]);
    }

    /**
     * @Route("/new", name="new_extend_contract", methods={"POST"},
     * options={"description"="Ajouter un nouveau prolongement contrat", "permission"="CONTRACT:EXTEND:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $extend = $this->extendManager->create($data, $agency);
            $response = (new JsonHelper($extend, 'Le prolongement a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['extend-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['extend-contract', 'photo']]);
    }

    /**
     * @Route("/{extend}/edit", name="edit_extend_contract", methods={"POST"},
     * options={"description"="Modifier un prolongement contrat", "permission"="CONTRACT:EXTEND:EDIT"})
     */
    public function edit(Request $request, $extend)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $extend = $this->extendManager->update($data, $extend, $agency);
            $response = (new JsonHelper($extend, 'Le prolongement a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['extend-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['extend-contract', 'photo']]);
    }

    /**
     * @Route("/{uuid}/activate", name="activate_short_contract", methods={"POST"}, 
     * options={"description"="Activation d'un contrat", "permission"="CONTRACT:SHORT:ACTIVATE"})
     */
    public function activate($uuid)
    {
        try {
            $contract = $this->extendManager->activate($uuid);
            $response = (new JsonHelper($contract, 'Contrat activé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['short-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['short-contract', 'photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_extend_contract", methods={"DELETE"},
     * options={"description"="Supprimer un prolongement contrat", "permission"="CONTRACT:EXTEND:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $extend = $this->extendManager->delete($uuid);
            $response = (new JsonHelper($extend, 'Le prolongement a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['extend-contract', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['extend-contract', 'photo']]);
    }
}
