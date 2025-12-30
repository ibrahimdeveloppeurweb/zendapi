<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\FolderTerminate;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Manager\Client\FolderTerminateManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\FolderTerminateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/folder/terminate")
 */
class FolderTerminateController extends AbstractController
{
    private $terminateRepository;
    private $folderRepository;
    private $customerRepository;
    private $terminateManager;
    public function __construct(
        FolderTerminateRepository $terminateRepository,
        FolderTerminateManager $terminateManager,
        CustomerRepository $customerRepository,
        FolderCustomerRepository $folderRepository
    ) {
        $this->terminateRepository = $terminateRepository;
        $this->customerRepository = $customerRepository;
        $this->folderRepository = $folderRepository;
        $this->terminateManager = $terminateManager;
    }

    /**
     * @Route("/", name="index_folder_terminate", methods={"GET"},
     * options={"description"="Liste des resiliations de dossier", "permission"="FOLDER:TERMINATE:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $folder = null;
        $customer = null;
        if (isset($data->folderUuid) && TypeVariable::is_not_null($data->folderUuid)) {
            $folder = $this->folderRepository->findOneByUuid($data->folderUuid);
        }
        if (isset($data->customerUuid) && TypeVariable::is_not_null($data->customerUuid)) {
            $customer = $this->customerRepository->findByUuid($data->customerUuid);
        }
        if($customer) {
            $folders = $this->folderRepository->findByCustomer($customer);
            $terminates = $this->terminateRepository->findBy(['agency' => $agency, 'folder' => $folders], ['createdAt' => 'DESC'], 30);
            return $this->json($terminates, 200, [], ['groups' => ['terminateF', 'photo', 'folderC']]);
        }
        if ($folder) {
            $terminates = $this->terminateRepository->findBy(['agency' => $agency, 'folder' => $folder], ['createdAt' => 'DESC'], 30);
            return $this->json($terminates, 200, [], ['groups' => ['terminateF', 'photo', 'folderC']]);
        }
        $terminates = $this->terminateRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        return $this->json($terminates, 200, [], ['groups' => ['terminateF']]);
    }

    /**
     * @Route("/new", name="new_folder_terminate", methods={"POST"},
     * options={"description"="Ajouter une nouvelle résiliation de dossier", "permission"="FOLDER:TERMINATE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $terminate = $this->terminateManager->create($data, $agency);
            $response = (new JsonHelper($terminate, 'La résiliation du dossier a été enregistrée avec succès',
                'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateF']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateF']]);
    }

    /**
     * @Route("/{terminate}/edit", name="edit_folder_terminate", methods={"POST"},
     * options={"description"="Modifier une résiliation de dossier", "permission"="FOLDER:TERMINATE:EDIT"})
     */
    public function edit(Request $request, $terminate)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $terminate = $this->terminateManager->update($data, $terminate, $agency);
            $response = (new JsonHelper($terminate, 'La résiliation du dossier ' . $terminate->getFolder()->getLibelle() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateF']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateF']]);
    }

    /**
     * @Route("/validate", name="validate_folder_terminate", methods={"POST"},
     * options={"description"="Validation de la résiliation de dossier", "permission"="FOLDER:TERMINATE:VALIDATE"})
     */
    public function validate(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $terminate = $this->terminateManager->validate($data, $agency);
            $response = (new JsonHelper($terminate, 'La résiliation du dossier a été validé avec succès.',
                'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateF']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateF']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_folder_terminate", methods={"DELETE"}, 
     * options={"description"="Supprimer une resiliation dossier", "permission"="FOLDER:TERMINATE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            /** @var FolderTerminate $terminate */
            $terminate = $this->terminateManager->delete($uuid);
            $response = (new JsonHelper($terminate, 'La résiliation du dossier ' . $terminate->getFolder()->getLibelle() . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['terminateF']]);
        }
        return $this->json($response, 200, [], ['groups' => ['terminateF']]);
    }
}
