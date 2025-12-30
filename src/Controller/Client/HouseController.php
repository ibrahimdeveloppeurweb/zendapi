<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\House;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\HouseManager;
use App\Repository\Client\BlockHouseRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/house")
 */
class HouseController extends AbstractController
{
    private $houseManager;
    private $ownerRepository;
    private $blockRepository;
    private $houseRepository;
    private $trusteeRepository;
    public function __construct(
        HouseManager $houseManager,
        OwnerRepository $ownerRepository,
        HouseRepository $houseRepository,
        TrusteeRepository $trusteeRepository,
        BlockHouseRepository $blockRepository
    ) {
        $this->houseManager = $houseManager;
        $this->ownerRepository = $ownerRepository;
        $this->blockRepository = $blockRepository;
        $this->houseRepository = $houseRepository;
        $this->trusteeRepository = $trusteeRepository;
    }

    /**
     * @Route("/", name="all_index_house", methods={"GET"},
     * options={"description"="Liste des biens", "permission"="HOUSE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $owner = null;
        $syndic = null;
        $houses = [];
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->ownerUuid) && TypeVariable::is_not_null($data->ownerUuid)) {
            $owner = $this->ownerRepository->findOneByUuid($data->ownerUuid);
        }
      
        if (isset($data->syndic) && TypeVariable::is_not_null($data->syndic)) {
            $syndic = $this->trusteeRepository->findOneByUuid($data->syndic);
        }

        if ($owner && !isset($data->type) && TypeVariable::is_not_null($data->type) && !isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            $houses = $this->houseRepository->findByAttribution($this->getUser(), $agency, $owner, $data);
            return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
        }
        if ($owner && isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $houses = $this->houseRepository->findByAttribution($this->getUser(), $agency, $owner, $data);

            // if (isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            //     $houses = $this->houseRepository->withRental($agency, $owner, $data->type, $data->etat, $this->getUser());
            //     return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
            // }
            return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
        }
        if ($owner && isset($data->mandat) && TypeVariable::is_not_null($data->mandat) && $data->mandat === 'MANDAT') {
            $houses = $this->houseRepository->findBy([
                'agency' => $agency,
                'owner' => $owner,
                'mandate' => null,
                'resilie' => false
            ], ['createdAt' => 'DESC'], 30);

            // $houses = $this->houseRepository->findByAttribution($this->getUser(), $agency, $owner, $data);
            return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
        }
        if ($owner) {
            $houses = $this->houseRepository->findBy([
                'agency' => $agency,
                'owner' => $owner,
            ], ['createdAt' => 'DESC'], 30);
            // $houses = $this->houseRepository->findByAttribution($this->getUser(), $agency, $owner, $data);
            return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
        }
        if ($syndic) {
           
            $houses = $this->houseRepository->findBySyndic($agency, $syndic);
            return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
        }

        // $houses = $this->houseRepository->findBy(['agency' => $this->getUser()->getAgency(), 'resilie' => false], ['createdAt' => 'DESC'], 30);
        $houses = $this->houseRepository->findByAttribution($this->getUser(), $agency, $owner, $data);
        return $this->json($houses, 200, [], ['groups' => ['house', 'photo', 'folder']]);
    }

    /**
     * @Route("/block", name="all_block_index_house", methods={"GET"},
     * options={"description"="Liste des blocks pour un bien", "permission"="HOUSE:BLOCK:LIST"})
     */
    public function indexBlock(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $house = null;
        $blocks = [];
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->houseUuid) && TypeVariable::is_not_null($data->houseUuid)) {
            $house = $this->houseRepository->findOneByUuid($data->houseUuid);
            $blocks = $this->blockRepository->findBy(["house" => $house]);
        }
        return $this->json($blocks, 200, [], ['groups' => ['blockHouse']]);
    }

    /**
     * @Route("/filter", name="house_filter", methods={"GET"},
     * options={"description"="Liste des biens pour le filtre", "permission"="HOUSE:LIST:FILTER"})
     */
    public function filter(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $houses = $this->houseRepository->findByAgency($agency);
        return $this->json($houses, 200, [], ['groups' => ['filter']]);
    }

    /**
     * @Route("/show", name="house_show", methods={"GET"},
     * options={"description"="Détails d'un bien", "permission"="HOUSE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $house = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $house = $this->houseRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house']]);
        }
        return $this->json($house, 200, [], ['groups' => ['house', 'photo', 'folder']]);
    }

    /**
     * @Route("/new", name="new_house", methods={"POST"},
     * options={"description"="Ajouter un nouveau bien", "permission"="HOUSE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
           
            $house = $this->houseManager->create($data, $agency);
            $response = (new JsonHelper($house, 'Le bien ' . $house->getNom() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house', 'photo', 'folder']]);
    }

    /**
     * @Route("/dash/viewer", name="house_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="OWNER:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $houses = $this->houseRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($houses, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house', 'file', 'folder']]);
    }

    /**
     * @Route("/attribution", name="attribution_house", methods={"POST"},
     * options={"description"="attribution de bien", "permission"="ATTRIBUTION:NEW"})
     */
    public function attribution(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $house = $this->houseManager->attribution($data, $agency);
            $response = (new JsonHelper($house, 'Le bien ' . $house->getNom() . ' a été attribuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house', 'photo', 'folder']]);
    }

    /**
     * @Route("/retirer", name="retirer_house", methods={"POST"},
     * options={"description"="retirer de bien", "permission"="RETIRER:NEW"})
     */
    public function retirer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $house = $this->houseManager->retirer($data, $agency);
            $response = (new JsonHelper($house, 'Le bien ' . $house->getNom() . ' a été re-attribuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house', 'photo', 'folder']]);
    }

    /**
     * @Route("/{house}/edit", name="edit_house", methods={"POST"},
     * options={"description"="Modifier un bien", "permission"="HOUSE:EDIT"})
     */
    public function edit(Request $request, $house)
    {
        try {
            $data = \json_decode($request->getContent());
            $house = $this->houseManager->update($data, $house);
            $response = (new JsonHelper($house, 'Le bien ' . $house->getNom() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['house', 'photo', 'folder']]);
    }

    /**
     * @Route("/{house}/delete", name="delete_house", methods={"DELETE"},
     * options={"description"="Supprimer un bien", "permission"="HOUSE:DELETE"})
     */
    public function delete($house)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $house = $this->houseManager->delete($house, $agency);
            $response = (new JsonHelper($house, 'Supprimer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['house', 'photo', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['default']]);
    }
}
