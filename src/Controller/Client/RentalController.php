<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\RentalManager;
use App\Repository\Client\BlockHouseRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/rental")
 */
class RentalController extends AbstractController
{
    /** @return string[] */
    private $groups = ['rental', 'file', 'photo'];
    private $rentalRepository;
    private $houseRepository;
    private $ownerRepository;
    private $blockRepository;
    private $trusteeRepository;
    private $rentalManager;
    public function __construct(
        RentalRepository $rentalRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        BlockHouseRepository $blockRepository,
        TrusteeRepository $trusteeRepository,
        RentalManager $rentalManager
    ) {
        $this->rentalRepository = $rentalRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->blockRepository = $blockRepository;
        $this->rentalManager = $rentalManager;
        // $this->groups = ['rental', 'file', 'photo'];
    }

    /**
     * @Route("/", name="index_rental", methods={"GET"},
     * options={"description"="Liste des locatives", "permission"="RENTAL:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $owner = null;
        $house = null;
        $syndic = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->ownerId) && TypeVariable::is_not_null($data->ownerId))
            $owner = $this->ownerRepository->findOneByUuid($data->ownerId); 
        
        if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic)) {
            $syndic = $this->trusteeRepository->findOneByUuid($data->syndic);
            
        }
        if (isset($data->houseId) && TypeVariable::is_not_null($data->houseId))
            $house = $this->houseRepository->findOneByUuid($data->houseId); 

        if ($syndic) {
            $houses = $this->rentalRepository->findBySyndic($agency, $syndic);
           
            return $this->json($houses, 200, [], ['groups' => ['rental', 'photo', 'folder']]);
        }
        $rentals = $this->rentalRepository->findByAttribution($this->getUser(), $agency, $owner, $house, $data);
        return $this->json($rentals, 200, [], ['groups' => ['rental', 'file', 'photo']]);
    }

    /**
     * @Route("/block", name="block_index_rental", methods={"GET"},
     * options={"description"="Liste des locative d un blocks", "permission"="RENTAL:BLOCK:LIST"})
     */
    public function indexBlock(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $block = null;
        $rentals = [];
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->blockId) && TypeVariable::is_not_null($data->blockId)) {
            $block = $this->blockRepository->findOneByUuid($data->blockId);
            $rentals = $block->getRentals();
        }
        return $this->json($rentals, 200, [], ['groups' => ['rental']]);
    }

    /**
     * @Route("/filter", name="rental_filter", methods={"GET"},
     * options={"description"="Liste des locatives pour le filtre", "permission"="RENTAL:LIST:FILTER"})
     */
    public function filter(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $rentals = $this->rentalRepository->findByAgency($agency);
        return $this->json($rentals, 200, [], ['groups' => ['filter']]);
    }

    /**
     * @Route("/show", name="show_rental", methods={"GET"},
     * options={"description"="Détails d'une locative", "permission"="RENTAL:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $rental = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $rental = $this->rentalRepository->findOneByUuid($data->uuid);
            
            return $this->json($rental, 200, [], ['groups' => ['rental']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rental']]);
        }
        return $this->json($rental, 200, [], ['groups' => ['rental', 'file', 'photo']]);
    }

    /**
     * @Route("/new", name="new_rental", methods={"POST"},
     * options={"description"="Ajouter une nouvelle locative", "permission"="RENTAL:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $rental = $this->rentalManager->create($data, $agency);
            $response = (new JsonHelper($rental, 'Locative N°' . $rental->getPorte() . ' ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rental', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rental', 'file', 'photo']]);
    }

    /**
     * @Route("/add/block", name="rental_add_block", methods={"POST"},
     * options={"description"="Ajouter une nouvelle locative a un block", "permission"="RENTAL:ADD:BLOCK"})
     */
    public function addBlock(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $rental = $this->rentalManager->addBlock($data, $agency);
            $response = (new JsonHelper($rental, 'Locative N°' . $rental->getPorte() . ' ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rental', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rental', 'file', 'photo']]);
    }

    /**
     * @Route("/dash/viewer", name="rental_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="RENTAL:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $rentals = $this->rentalRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($rentals, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rental', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rental', 'file', 'folder']]);
    }


    /**
     * @Route("/{rental}/edit", name="edit_rental", methods={"POST"},
     * options={"description"="Modifier une locative", "permission"="RENTAL:EDIT"})
     */
    public function edit(Request $request, $rental)
    {
        try {
            $data = \json_decode($request->getContent());
            $rental = $this->rentalManager->update($data, $rental);
            $response = (new JsonHelper($rental, 'Locative porte N°' . $rental->getPorte() . ' modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rental', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => $this->groups]);
    }

    /**
     * @Route("/{rental}/delete", name="delete_rental", methods={"DELETE"},
     * options={"description"="Supprimer une locative", "permission"="RENTAL:DELETE"})
     */
    public function delete($rental)
    {
        try {
            $this->rentalManager->delete($rental);
            $response = (new JsonHelper(null, 'Locative supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rental', 'file', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rental', 'file', 'photo']]);
    }
}
