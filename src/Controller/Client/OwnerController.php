<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OwnerManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/owner")
 */
class OwnerController extends AbstractController
{
    private $ownerManager;
    private $userRepository;
    private $ownerRepository;
    private $contraintManager;
    private $syndicRepository;
    public function __construct(
        OwnerManager $ownerManager,
        UserRepository $userRepository,
        OwnerRepository $ownerRepository,
        TrusteeRepository $syndicRepository,
        ContraintManager $contraintManager
    ) {
        $this->ownerManager = $ownerManager;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->syndicRepository = $syndicRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_owner", methods={"GET"}, 
     * options={"description"="Liste des propriétaires", "permission"="OWNER:LIST"})
     */
    public function index(Request $request)
    {
        $owners = [];
        $syndic = null;
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic) && $data->syndic){
                $syndic = $this->syndicRepository->findOneByUuid($data->syndic);
            }
            $res = $this->ownerRepository->findByAttribution($this->getUser(), $data, $agency, $syndic);
            $owners = $this->ownerManager->withoutOnlyOutdatedMandates($res);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner']]);
        }
        return $this->json($owners, 200, [], ['groups' => ['owner', 'file', 'folder']]);

    }

    /**
     * @Route("/filter", name="owner_filter", methods={"GET"},
     * options={"description"="Liste des proprietaires pour le filtre", "permission"="OWNER:LIST:FILTER"})
     */
    public function filter(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $owners = $this->ownerRepository->findByAgency($agency);
        return $this->json($owners, 200, [], ['groups' => ['filter']]);
    }

    /**
     * @Route("/show", name="owner_show", methods={"GET"}, 
     * options={"description"="Détails d'un propriétaire", "permission"="OWNER:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $owner = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $owner = $this->ownerRepository->findOneByUuid($data->uuid);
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
        return $this->json($owner, 200, [], ['groups' => ['owner', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_owner_new_new", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau propriétaire", "permission"="OWNER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $owner = $this->ownerManager->create($content, $agency, null);
            $response = (new JsonHelper($owner, 'Proprietaire ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['owner', 'file', 'folder']]);
    }

    /**
     * @Route("/dash/viewer", name="owner_dash_viewer", methods={"POST"}, 
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="OWNER:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $owners = $this->ownerRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($owners, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['owner', 'file', 'folder']]);
    }

    /**
     * @Route("/{owner}/edit", name="edit_owner", methods={"POST"}, 
     * options={"description"="Modifier un propriétaire", "permission"="OWNER:EDIT"})
     */
    public function edit(Request $request, $owner)
    {
        try {
            $data = \json_decode($request->getContent());
            $owner = $this->ownerManager->update($data, $owner);
            $response = (new JsonHelper($owner, 'Modifier avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => 'default']);
    }

    /**
     * @Route("/{owner}/delete", name="delete_owner", methods={"DELETE"}, 
     * options={"description"="Supprimer un propriétaire", "permission"="OWNER:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $agency = AgencyHelper::agency($this->getUser());
        $check = $this->ownerRepository->findOneBy(['agency' => $agency, 'uuid' => $data->owner]);
        try {
            $nom = $check ? $check->getNom() : '';
            $this->ownerManager->delete($data->owner, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Le propriétaire ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner', 'photo']]);
        }
        return $this->json($response, 200, []);
    }

    /**
     * @Route("/account/statements", name="owner_account_statements", methods={"GET"}, 
     * options={"description"="Relevé de compte d'un propriétaire", "permission"="OWNER:SHOW"})
     */
    public function accountStatements(Request $request) {
        $statements = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $statements = $this->ownerManager->getAccountStatements($data);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner']]);
        }
        return $this->json($statements, 200, [], ['groups' => ['owner', 'file', 'folder']]);
    }

    /**
     * @Route("/committees", name="owner_committees", methods={"GET"}, 
     * options={"description"="Commission d'un propriétaire", "permission"="OWNER:SHOW"})
     */
    public function committees(Request $request) {
        $committees = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $committees = $this->ownerManager->getCommittees($data);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['owner']]);
        }
        return $this->json($committees, 200, [], ['groups' => ['owner', 'file', 'folder']]);
    }
}
