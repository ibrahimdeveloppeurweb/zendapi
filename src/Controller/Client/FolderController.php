<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\FolderCustomer;
use App\Manager\Client\FolderManager;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FolderCustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/folder/customer")
 */
class FolderController extends AbstractController
{
    private $folderManager;
    private $ownerRepository;
    private $folderRepository;
    private $customerRepository;
    public function __construct(
        FolderManager $folderManager,
        OwnerRepository $ownerRepository,
        CustomerRepository $customerRepository,
        FolderCustomerRepository $folderRepository
    ) {
        $this->folderManager = $folderManager;
        $this->ownerRepository = $ownerRepository;
        $this->folderRepository = $folderRepository;
        $this->customerRepository = $customerRepository;
    }

    /**
     * @Route("/", name="index_folder", methods={"GET"},
     * options={"description"="Liste des dossiers", "permission"="FOLDER:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $customer = null;
        $owner = null;
        if (isset($data->customerUuid) && TypeVariable::is_not_null($data->customerUuid)) {
            $customer = $this->customerRepository->findOneByUuid($data->customerUuid);
        }
        if (isset($data->ownerUuid) && TypeVariable::is_not_null($data->ownerUuid)) {
            $owner = $this->ownerRepository->findOneByUuid($data->ownerUuid);
        }
        if ($customer && isset($data->etat) && TypeVariable::is_not_null($data->etat) && $owner) {
            $folderRow = $this->folderRepository->findBy(['agency' => $agency, 'customer' => $customer, 'etat' => $data->etat], ['createdAt' => 'DESC']);
            $folders = [];
            foreach ($folderRow as $item) {
                if($item->getMotif() === FolderCustomer::MOTIF['PROPRIETAIRE']){
                    foreach ($item->getHouses() as $key) {
                        if($key->getBien()->getOwner() === $owner){
                            $folders[] = $item;
                        }
                    }
                }
            }
            return $this->json($folders, 200, [], ['groups' => ['folderC', 'file', 'folder']]);
        }
        if ($customer && isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            $folders = $this->folderRepository->findBy(['agency' => $agency,'customer' => $customer,'etat' => $data->etat],['createdAt' => 'DESC'], 30);
            return $this->json($folders, 200, [], ['groups' => ['folderC', 'file', 'folder']]);
        }
        if ($customer) {
            $folders = $this->folderRepository->findBy(['agency' => $agency, 'customer' => $customer,], ['createdAt' => 'DESC'], 30);
            return $this->json($folders, 200, [], ['groups' => ['folderC', 'file', 'folder']]);
        }
        $folders = $this->folderRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($folders, 200, [], ['groups' => ['folderC']]);
    }

    /**
     * @Route("/new", name="new_folder", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau dossier client", "permission"="FOLDER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $folder = $this->folderManager->create($data, $agency);
            $response = (new JsonHelper($folder, 'Ouverture du dossier du client '.$folder->getCustomer()->getNom().' enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderC', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['folderC']]);
    }

    /**
     * @Route("/{folder}/edit", name="edit_folder", methods={"POST"}, 
     * options={"description"="Modifier un dossier client", "permission"="FOLDER:EDIT"})
     */
    public function edit(Request $request, $folder)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $folder = $this->folderManager->update($data, $folder, $agency);
            $response = (new JsonHelper($folder, 'Dossier du client '.$folder->getCustomer()->getNom().' modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderC', 'photo']]);
        } 
        return $this->json($response, 200, [], ['groups' => ['folderC']]);
    }

    /**
     * @Route("/{folder}/activate", name="activate_folder", methods={"POST"}, 
     * options={"description"="Activation d'un dossier client", "permission"="FOLDER:ACTIVATE"})
     */
    public function activate($folder)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $contract = $this->folderManager->activate($folder, $agency);
            $response = (new JsonHelper($contract, 'Contrat activé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['folderC', 'photo']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderC', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['folderC', 'photo']]);
    }

    /**
     * @Route("/{folder}/delete", name="delete_folder", methods={"DELETE"}, 
     * options={"description"="Supprimer un dossier client", "permission"="FOLDER:DELETE"})
     */
    public function delete($folder)
    {
        try {
            $folder = $this->folderManager->delete($folder);
            $response = (new JsonHelper($folder, 'Supprimé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderC', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['folderC']]);
    }
}