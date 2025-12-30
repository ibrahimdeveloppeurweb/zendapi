<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Admin\UserManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\ServiceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/user")
 */
class UserController extends AbstractController
{
    private $userManager;
    private $userRepository;
    private $serviceRepository;
    public function __construct(
        UserManager $userManager,
        UserRepository $userRepository,
        ServiceRepository $serviceRepository
    ) {
        $this->userManager = $userManager;
        $this->userRepository = $userRepository;
        $this->serviceRepository = $serviceRepository;
    }

    /**
     * @Route("/", name="agency_index_user", methods={"GET"}, 
     * options={"description"="Liste des utilisateurs", "permission"="USER:AGENCY:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $service = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->withTicket) && TypeVariable::is_not_null($data->withTicket) && $data->withTicket === true) {
            $users = $this->userRepository->findUsersWithTicket($agency);
            return $this->json($users, 200, [], ['groups' => ["user", "file", "photo"]]);
        }
        if (isset($data->serviceId) && TypeVariable::is_not_null($data->serviceId)) { 
            $service = $this->serviceRepository->findOneByUuid($data->serviceId);
        }
        $agency = AgencyHelper::agency($this->getUser());
        if ($service) {
            $users = $this->userRepository->findBy(['service' => $service,'agency' => $agency]);
            return $this->json($users, 200, [], ['groups' => ["user", "file", "photo"]]);
        }
        if(isset($data->serviceName) && TypeVariable::is_not_null($data->serviceName)){
            $users = $this->userRepository->findByService("AGENCY", $data->serviceName, $agency);
            return $this->json($users, 200, [], ['groups' => ["user", "file", "photo"]]);
        }else{
            $users = $this->userRepository->findBy(['admin' => null, 'owner' => null, 'tenant' => null, 'customer' => null, 'agency' => $agency
            ], ['id' => 'ASC'], 50);
        }
        
        return $this->json($users, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/filter", name="filter_user", methods={"GET"},
     * options={"description"="Liste des utilisateurs pour le filtre", "permission"="USER:LIST:FILTER"})
     */
    public function filter(Request $request): Response
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $users = $this->userRepository->findByAgency($agency);
        return $this->json($users, 200, [], ['groups' => ['filter']]);
    }

    /**
     * @Route("/password", name="show_user", methods={"GET"}, 
     * options={"description"="Mot de passe utilisateur", "permission"="USER:PASSWORD"})
     */
    public function password(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $user = null;
            $datas =[];
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $user = $this->userRepository->findOneByUuid($data->uuid);
                $datas['password'] = $user->getPassword();
            }
            return $this->json($datas, 200, [], ['groups' => ["user", "file", "photo"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
        return $this->json($datas, 200, [], ['groups' => ["user", "file", "photo"]]);
    }


    /**
     * @Route("/agency/edit/img", name="img_user", methods={"POST"}, 
     * options={"description"="Mot de passe utilisateur", "permission"="USER:PHOTO"})
     */
    public function img(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $user = $this->userManager->img($data, $agency);
            $response = (new JsonHelper($user, 'Photo de profil ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', "user", "file", "photo"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/agency/show", name="show_user_agency", methods={"GET"}, 
     * options={"description"="Détails d'un utilisateur", "permission"="USER:AGENCY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
            $user = $this->userRepository->findOneByUuid($data->uuid);
            return $this->json($user, 200, [], ['groups' => ["user", "file", "photo"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
        return $this->json($user, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/new", name="new_user_agency", methods={"POST"},
     * options={"description"="Ajouter un nouveau utilisateur", "permission"="USER:AGENCY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $user = $this->userManager->createUserAgency($data, $agency, false, $data->password);
            $response = (new JsonHelper($user, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['default', "user", "file", "photo"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_user_agency", methods={"POST"}, 
     * options={"description"="Modifier un utilisateur", "permission"="USER:AGENCY:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $user = $this->userManager->update($uuid, $data);
            $response = (new JsonHelper($user, 'Ajouter avec succès','success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
    }

    /**
     * @Route("/{uuid}/rate", name="rate_user", methods={"POST"},
     * options={"description"="Note d'un utilisateur"})
     */
    public function rate(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $user = $this->userManager->rate($uuid, $data)  ;
            $response = (new JsonHelper($user, "Note de l' utilisateur ". $this->getUser()->getNom() .' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }
}