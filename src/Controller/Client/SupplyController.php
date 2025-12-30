<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\SupplyManager;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/supply")
 */
class SupplyController extends AbstractController
{
    private $supplyManager;
    private $supplyRepository;
    private $treasuryRepository;
    public function __construct(
        SupplyManager $supplyManager,
        SupplyRepository $supplyRepository,
        TreasuryRepository $treasuryRepository
    ) {
        $this->supplyManager = $supplyManager;
        $this->supplyRepository = $supplyRepository;
        $this->treasuryRepository = $treasuryRepository;
    }

    /**
     * @Route("/", name="supply_index", methods={"GET"},
     * options={"description"="Liste des approvisionnement", "permission"="SUPPLY:LIST"})
     */
    public function index(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $treasury = null;
        if (isset($data->treasury) && TypeVariable::is_not_null($data->treasury)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        }
        if ($treasury) {
            $supplies = $this->supplyRepository->findByEmetteurRecepteur($treasury, $agency);
            return $this->json($supplies, 200, [], ['groups' => ['supply']]);
        }
        $supplies = $this->supplyRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 30);
        return $this->json($supplies, 200, [], ['groups' => ['supply']]);
    }

    /**
     * @Route("/show", name="supply_show", methods={"GET"},
     * options={"description"="Details d'un approvisionnement", "permission"="SUPPLY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $supply = $this->supplyRepository->findOneByUuid($data->uuid);
            if(!$supply){
                $response = (new JsonHelper($supply, 'Approvisionnement introuvable', 'success', 201, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['supply', 'file', 'folder']]);
            }else{
                $response = (new JsonHelper($supply, null, 'success', 201, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['supply']]);
        }
        return $this->json($supply, 200, [], ['groups' => ['supply','photo']]);
    }

    /**
     * @Route("/new", name="new_supply", methods={"POST"}, 
     * options={"description"="Créer un approvisionnement", "permission"="SUPPLY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $supply = $this->supplyManager->create($content, $agency);
            $response = (new JsonHelper($supply, 'Approvisionnement ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['supply', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'folder']]);
    }

    /**
     * @Route("/{supply}/edit", name="edit_supply", methods={"POST"},
     * options={"description"="Modifier une approvisionnement", "permission"="SUPPLY:EDIT"})
     */
    public function edit(Request $request, $supply)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $supply = $this->supplyManager->update($data, $supply, $agency);
            $response = (new JsonHelper($supply, 'Approvisionnement ' . $supply->getLibelle() . ' modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'folder']]);
        }

    }

    /**
     * @Route("/{uuid}/validate", name="payment_supply", methods={"POST"}, 
     * options={"description"="Validation d'un approvisionnement", "permission"="SUPPLY:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $supply = $this->supplyManager->validate($uuid, $agency);
            $response = (new JsonHelper($supply, 'Approvisionnement validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'photo', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['supply', 'file', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'photo', 'folder']]);
    }

    /**
     * @Route("/{supply}/delete", name="delete_supply", methods={"DELETE"},
     * options={"description"="Supprimer une approvisionnement", "permission"="SUPPLY:DELETE"})
     */
    public function delete($supply)
    {
        $supply = $this->supplyRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $supply]);
        try {
            $name = $supply->getLibelle();
            $supply = $this->supplyManager->delete($supply, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Approvisionnement ' . $name . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['supply', 'file', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}
