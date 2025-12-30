<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\Deposit;
use App\Manager\Client\DepositManager;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\DepositRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/deposit")
 */
class DepositController extends AbstractController
{ 
    private $depositManager;
    private $ownerRepository;
    private $depositRepository;
    public function __construct(
        DepositManager $depositManager,
        OwnerRepository $ownerRepository,
        DepositRepository $depositRepository
    ) {
        $this->depositManager = $depositManager;
        $this->ownerRepository = $ownerRepository;
        $this->depositRepository = $depositRepository;
    }

    /**
     * @Route("/", name="index_deposit", methods={"GET"},
     * options={"description"="Liste des Dépôts d'argent", "permission"="DEPOSIT :LIST"})
     */
    public function index(Request $request): Response
    {
        $data = json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $owner = null;

        if (isset($data->ownerUuid) && !empty($data->ownerUuid) && TypeVariable::is_not_null($data->ownerUuid)) {
            $owner = $this->ownerRepository->findOneByUuid($data->ownerUuid);
        } 
        if($owner){
            $deposits = $this->depositRepository->findBy(["agency" => $agency, "owner" => $owner]);
            return $this->json($deposits, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
        }
        $deposits = $this->depositRepository->findBy(["agency" => $agency]);
        return $this->json($deposits, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
    }

    /**
     * @Route("/show", name="show_deposit", methods={"GET"},
     * options={"description"="Détails d'un Dépôt d'argent", "permission"="DEPOSIT :SHOW"})
     */
    public function show(Request $request): Response
    {  
        $data = \json_decode(json_encode($request->query->all()));
        $rental = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $rental = $this->depositRepository->findOneByUuid($data->uuid);
            
            return $this->json($rental, 200, [], ['groups' => ['deposit']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['deposit']]);
        }
        return $this->json($rental, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
    }

    /**
     * @Route("/new", name="new_deposit", methods={"POST"},
     * options={"description"="Ajouter un Dépôt d'argent", "permission"="DEPOSIT :NEW"})
     */
    public function new(Request $request): Response
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $deposit = $this->depositManager->create($data, $agency);
            $response = (new JsonHelper($deposit, "Dépôt d'argent effectué avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['deposit', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
    }

    /**
     * @Route("/validate", name="validate_deposit", methods={"POST"},
     * options={"description"="Valider un Dépôt d'argent", "permission"="DEPOSIT :VALIDATE"})
     */
    public function validate(Request $request): Response
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            
            $deposit = $this->depositManager->validate($data, $agency);
            $response = (new JsonHelper($deposit, "Dépôt d'argent validé avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['deposit', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_deposit", methods={"POST"},
     * options={"description"="Modifier un Dépôt d'argent", "permission"="DEPOSIT :EDIT"})
     */
    public function update(Request $request, $uuid): Response
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $deposit = $this->depositManager->edit($uuid, $data, $agency);
            $response = (new JsonHelper($deposit, "Dépôt d'argent modifié avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['deposit', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_deposit", methods={"DELETE"},
     * options={"description"="Supprimer un Dépôt d'argent", "permission"="DEPOSIT :DELETE"})
     */
    public function delete($uuid): Response
    {
        try {
            $this->depositManager->delete($uuid);
            $response = (new JsonHelper(null, "Dépôt d'argent supprimée avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['deposit', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['deposit', 'file', 'photo']]);
    }
}