<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Entity\Client\Spent;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\SpentManager;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/spent")
 */
class SpentController extends AbstractController
{
    private $spentManager;
    private $spentRepository;
    private $ownerRepository;
    private $houseRepository;
    private $treasuryRepository;
    public function __construct(
        SpentManager $spentManager,
        SpentRepository $spentRepository,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        TreasuryRepository $treasuryRepository
    ) {
        $this->spentManager = $spentManager;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->spentRepository = $spentRepository;  
        $this->treasuryRepository = $treasuryRepository;
    }

    /**
     * @Route("/", name="index_spent", methods={"GET"},
     * options={"description"="Liste des depenses", "permission"="SPENT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $owner = null;
        $house = null;
        $treasury = null;
        if (isset($data->treasury) && TypeVariable::is_not_null($data->treasury)) {
            $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        }
        if (isset($data->owner) && TypeVariable::is_not_null($data->owner)) {
            $owner = $this->ownerRepository->findOneByUuid($data->owner);
        }
        if (isset($data->house) && TypeVariable::is_not_null($data->house)) {
            $house = $this->houseRepository->findOneByUuid($data->house);
        }

        if ($treasury && (isset($data->dateD) && TypeVariable::is_not_null($data->dateD)) && (isset($data->dateF) && TypeVariable::is_not_null($data->dateF))) {
            $dateDeb = new \DateTime($data->dateD);
            $dateFin = new \DateTime($data->dateF);
            $spents = $this->spentRepository->findByDate($agency, $treasury, $dateDeb, $dateFin, Spent::ETAT['VALIDE'], Spent::STATUS['CONFIRMER']);      
            return $this->json($spents, 200, [], ['groups' => ['spent', 'file', 'folder']]);
        }

        if ($treasury && isset($data->status) && TypeVariable::is_not_null($data->status)) {
            $spents = $this->spentRepository->findBy(['agency' => $agency,'treasury' => $treasury,'status' => $data->status], ['createdAt' => 'DESC'], 20);
            return $this->json($spents, 200, [], ['groups' => ['spent', 'file', 'folder']]);
        }

        if ($treasury) {
            $spents = $this->spentRepository->findBy(['agency' => $agency,'treasury' => $treasury], ['createdAt' => 'DESC'], 20);
            return $this->json($spents, 200, [], ['groups' => ['spent', 'file', 'folder']]);
        }

        if ($house) {
            $spents = $this->spentRepository->findByHouse($house, $agency, Spent::REVERSE['NON']);
            return $this->json($spents, 200, [], ['groups' => ['spent', 'file', 'folder']]);
        }

        if ($owner) {
            $spents = $this->spentRepository->findByOwner($owner, $agency, Spent::REVERSE['NON']);
            return $this->json($spents, 200, [], ['groups' => ['spent', 'file', 'folder']]);
        }
        $spents = $this->spentRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($spents, 200, [], ['groups' => ['spent', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_spent", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle depense", "permission"="SPENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $spent = $this->spentManager->create($data, $agency);
            $response = (new JsonHelper($spent, 'Ajout de depense enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['spent', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['spent']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validation_spent", methods={"POST"}, 
     * options={"description"="Validation d'une depense", "permission"="SPENT:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $spent = $this->spentManager->validate($uuid, $agency);
            $response = (new JsonHelper($spent, 'Depense validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['spent']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['spent', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['spent']]);
    }

    /**
     * @Route("/{spent}/edit", name="edit_spent", methods={"POST"},
     * options={"description"="Modifier une approvisionnement", "permission"="SPENT:EDIT"})
     */
    public function edit(Request $request, $spent)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $spent = $this->spentManager->update($data, $spent, $agency);
            $response = (new JsonHelper($spent, 'La dépense ' . $spent->getMotif() . ' modifié avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['spent']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['spent', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['spent']]);
    }
    
    /**
     * @Route("/{spent}/delete", name="delete_spent", methods={"DELETE"},
     * options={"description"="Supprimer une depense", "permission"="SPENT:DELETE"})
     */
    public function delete($spent)
    {
        $agency = AgencyHelper::agency($this->getUser());
        try {
            $spent = $this->spentManager->delete($spent, $agency);
            $response = (new JsonHelper(null, 'La dépense a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, 200, [], ['groups' => ['spent']]);
        }
        return $this->json($response, 200, []);
    }
}