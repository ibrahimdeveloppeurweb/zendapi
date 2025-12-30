<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\MutateManager;
use App\Repository\Client\MutateRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/mutate")
 */
class MutateController extends AbstractController
{
    private $customerRepository;
    private $mutateRepository;
    private $mutateManager;

    public function __construct(
        CustomerRepository $customerRepository,
        MutateRepository $mutateRepository,
        MutateManager $mutateManager
    ) {
        $this->customerRepository = $customerRepository;
        $this->mutateRepository = $mutateRepository;
        $this->mutateManager = $mutateManager;
    }

    /**
     * @Route("/", name="index_mutate", methods={"GET"},
     * options={"description"="Liste des mutations de dossier", "permission"="MUTATE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $customer = null;
        if (isset($data->customerUuid) && TypeVariable::is_not_null($data->customerUuid)) {
            $customer = $this->customerRepository->findOneByUuid($data->customerUuid);
        }
        if ($customer) {
            $mutates = $this->mutateRepository->findByCustomer($agency, $customer);
            return $this->json($mutates, 200, [], ['groups' => ['mutate', 'photo', 'folderC']]);
        }
        $mutates = $this->mutateRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($mutates, 200, [], ['groups' => ['mutate']]);
    }

    /**
     * @Route("/new", name="new_mutate", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle mutation de dossier", "permission"="MUTATE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $mutate = $this->mutateManager->create($data, $agency);
            $response = (new JsonHelper($mutate, 'Mutation'.$mutate->getCode().' enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mutate', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mutate']]);
    }

    /**
     * @Route("/{mutate}/edit", name="edit_mutate", methods={"POST"}, 
     * options={"description"="Modifier une mutation de dossier", "permission"="MUTATE:EDIT"})
     */
    public function edit(Request $request, $mutate)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $mutate = $this->mutateManager->update($data, $mutate, $agency);
            $response = (new JsonHelper($mutate, 'Mutation '.$mutate->getCode().' modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mutate', 'photo']]);
        } 
        return $this->json($response, 200, [], ['groups' => ['mutate']]);
    }

    /**
     * @Route("/{mutate}/validate", name="validate_mutate", methods={"POST"}, 
     * options={"description"="Validation d'une mutation de dossier", "permission"="MUTATE:VALIDATE"})
     */
    public function validate($mutate)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $mutate = $this->mutateManager->validate($mutate, $agency);
            $response = (new JsonHelper($mutate, 'Mutation de dossier validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['mutate', 'photo']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mutate', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mutate', 'photo']]);
    }

    /**
     * @Route("/{mutate}/delete", name="delete_mutate", methods={"DELETE"}, 
     * options={"description"="Supprimer une mutation de dossier", "permission"="MUTATE:DELETE"})
     */
    public function delete($mutate)
    {
        try {
            $mutate = $this->mutateManager->delete($mutate);
            $response = (new JsonHelper($mutate, 'Supprimé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mutate', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mutate']]);
    }
}