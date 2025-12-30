<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OwnerManager;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\OwnerCoManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/ownerco")
 */
class OwnerCoController extends AbstractController
{
    private $ownerCoManager;
    private $userRepository;
    private $ownerCoRepository;
    private $contraintManager;
    private $trusteeRepository;
    public function __construct(
        OwnerCoManager $ownerCoManager,
        UserRepository $userRepository,
        OwnerCoRepository $ownerCoRepository,
        ContraintManager $contraintManager,
        TrusteeRepository $trusteeRepository,
    ) {
        $this->ownerCoManager = $ownerCoManager;
        $this->userRepository = $userRepository;
        $this->ownerCoRepository = $ownerCoRepository;
        $this->contraintManager = $contraintManager;
        $this->trusteeRepository = $trusteeRepository;
    }

    /**
     * @Route("/", name="index_owner_co", methods={"GET"}, 
     * options={"description"="Liste des copropriétaires", "permission"="OWNERCO:LIST"})
     */
    public function index(Request $request)
    {
        $owners = [];
        try {
            $data = \json_decode(json_encode($request->query->all()));
            $trustee = null;

            if(isset($data->syndic) && $data->syndic != '' && $data->syndic != null && $data->syndic != 'null'){
                $trustee = $this->trusteeRepository
                               ->findOneByUuid($data->syndic);
            }
            if(TypeVariable::is_not_null($trustee)){
                $owners = $this->ownerCoRepository->findByTrustee($trustee);
                return $this->json($owners, 200, [], ['groups' => ['default','owner-co', 'file', 'folder']]);
            }

            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $owners = $this->ownerCoRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 50);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default','owner']]);
        }
        return $this->json($owners, 200, [], ['groups' => ['default','owner-co', 'file', 'folder']]);

    }
    


    /**
     * @Route("/show", name="owner_co_show", methods={"GET"}, 
     * options={"description"="Détails d'un copropriétaire", "permission"="OWNERCO:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $owner = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $owner = $this->ownerCoRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $owner = $user->getOwner();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner']]);
        }
        return $this->json($owner, 200, [], ['groups' => ['owner-co', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_owner_co", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau copropriétaire", "permission"="OWNERCO:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $owner = $this->ownerCoManager->create($content, $agency, null);
            $response = (new JsonHelper($owner, 'Coproprietaire ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['owner-co', 'file', 'folder']]);
    }

    /**
     * @Route("/{owner}/edit", name="edit_owner_co", methods={"POST"}, 
     * options={"description"="Modifier un copropriétaire", "permission"="OWNERCO:EDIT"})
     */
    public function edit(Request $request, $owner)
    {
        try {
            $data = \json_decode($request->getContent());
            $owner = $this->ownerCoManager->update($data, $owner);
            $response = (new JsonHelper($owner, 'Modifier avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner-co', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => 'default']);
    }

    /**
     * @Route("/{owner}/delete", name="delete_owner_co", methods={"DELETE"}, 
     * options={"description"="Supprimer un copropriétaire", "permission"="OWNERCO:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $agency = AgencyHelper::agency($this->getUser());
        $check = $this->ownerCoRepository->findOneBy(['agency' => $agency, 'uuid' => $data->owner]);
        try {
            $nom = $check ? $check->getNom() : '';
            $this->ownerCoManager->delete($data->owner, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Le copropriétaire ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner-co', 'photo']]);
        }
        return $this->json($response, 200, []);
    }


 
}
