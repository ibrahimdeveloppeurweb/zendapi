<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\Withdrawll;
use App\Manager\Client\WithdrawllManager;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\WithdrawllRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/withdrawll")
 */
class WithdrawllController extends AbstractController
{

    private $houseRepository;
    private $ownerRepository;
    private $withdrawllManager;
    private $withdrawllRepository;
    public function __construct(
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        WithdrawllManager $withdrawllManager,
        WithdrawllRepository $withdrawllRepository
    ) {
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->withdrawllManager = $withdrawllManager;
        $this->withdrawllRepository = $withdrawllRepository;
    }

    /**
     * @Route("/", name="index_withdrawll", methods={"GET"},
     * options={"description"="Liste des retraits d'argent", "permission"="WITHDRALL:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $owner = null;
        $house = null;

        if (isset($data->ownerUuid) && !empty($data->ownerUuid) && TypeVariable::is_not_null($data->ownerUuid)) {
            $owner = $this->ownerRepository->findOneByUuid($data->ownerUuid);
        }
        if (isset($data->houseUuid) && !empty($data->houseUuid) && TypeVariable::is_not_null($data->houseUuid)) {
            $house = $this->houseRepository->findOneByUuid($data->houseUuid);
        }

        // Filtrer par bien (pour le formulaire de reversement)
        if ($house) {
            $criteria = [
                "agency" => $agency,
                "house" => $house,
                "etat" => Withdrawll::ETAT['VALIDE'],
                "reverse" => Withdrawll::REVERSE['NON']
            ];
            $withdrawlls = $this->withdrawllRepository->findBy($criteria, ['createdAt' => 'DESC']);
            return $this->json($withdrawlls, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
        }

        // Filtrer par propriétaire
        if ($owner) {
            $withdrawlls = $this->withdrawllRepository->findBy(["agency" => $agency, "owner" => $owner], ['createdAt' => 'DESC']);
            return $this->json($withdrawlls, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
        }

        $withdrawlls = $this->withdrawllRepository->findBy(["agency" => $agency], ['createdAt' => 'DESC']);
        return $this->json($withdrawlls, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
    }

    /**
     * @Route("/show", name="show_withdrawll", methods={"GET"},
     * options={"description"="Détails d'un retraits d'argent", "permission"="WITHDRALL:SHOW"})
     */
    public function show(Request $request): Response
    {  
        $data = \json_decode(json_encode($request->query->all()));
        $rental = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $rental = $this->withdrawllRepository->findOneByUuid($data->uuid);
            
            return $this->json($rental, 200, [], ['groups' => ['withdrawll']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['withdrawll']]);
        }
        return $this->json($rental, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
    }

    /**
     * @Route("/new", name="new_withdrawll", methods={"POST"},
     * options={"description"="Ajouter un retrait d'argent", "permission"="WITHDRALL:NEW"})
     */
    public function new(Request $request): Response
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $withdrawll = $this->withdrawllManager->create($data, $agency);
            $response = (new JsonHelper($withdrawll, "Retrait d'argent effectué avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['withdrawll', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
    }

    /**
     * @Route("/validate", name="validate_withdrawll", methods={"POST"},
     * options={"description"="Valider un retrait d'argent", "permission"="WITHDRALL:VALIDATE"})
     */
    public function validate(Request $request): Response
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            
            $withdrawll = $this->withdrawllManager->validate($data, $agency);
            $response = (new JsonHelper($withdrawll, "Retrait d'argent validé avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['withdrawll', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_withdrawll", methods={"POST"},
     * options={"description"="Modifier un retrait d'argent", "permission"="WITHDRALL:EDIT"})
     */
    public function update(Request $request,  $uuid): Response
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $withdrawll = $this->withdrawllManager->edit($uuid, $data, $agency);
            $response = (new JsonHelper($withdrawll, "Retrait d'argent modifié avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['withdrawll', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_withdrawll", methods={"DELETE"},
     * options={"description"="Supprimer un retrait d'argent", "permission"="WITHDRALL:DELETE"})
     */
    public function delete($uuid): Response
    {
       
        try {
            $this->withdrawllManager->delete($uuid);
            $response = (new JsonHelper(null, "retrait d'argent supprimée avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['withdrawll', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['withdrawll', 'file', 'photo']]);
    }
}