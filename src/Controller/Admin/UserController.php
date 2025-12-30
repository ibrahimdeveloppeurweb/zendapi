<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Admin\UserManager;
use App\Repository\Admin\UserRepository;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/user")
 */
class UserController extends AbstractController
{
    private $userRepository;
    private $userManager;
    public function __construct(
        UserRepository $userRepository,
        UserManager $userManager
    )
    {
        $this->userRepository = $userRepository;
        $this->userManager = $userManager;
    }

    /**
     * @Route("/", name="index_user_admin", methods={"GET"},
     * options={"description"="Liste des utilisateurs admin", "permission"="USER:ADMIN:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        if ($data->service && TypeVariable::is_not_null($data->service)) {
            $users = $this->userRepository->findByService('ADMIN', $data->service, null);
            return $this->json($users, 200, [], ['groups' => ["user", "file", "photo"]]);
        }
        $users = $this->userRepository->findByAdmin();
        return $this->json($users, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/new", name="new_user_admin", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau utilisateur", "permission"="USER:ADMIN:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $user = $this->userManager->create($data, null);
            $response = (new JsonHelper($user, 'Utilisateur '.$user->getNom().' ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo", "bb"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/signature", name="signature_user", methods={"POST"}, 
     * options={"description"="Ajouter la signature d'un utilisateur", "permission"="USER:SIGNATURE"})
     */
    public function signature(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $user = $this->userManager->signature($data);
            $response = (new JsonHelper($user, "La Signature de l'utilisateur ".$user->getNom().' a été ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }


    /**
     * @Route("/show", name="show_user_admin", methods={"GET"}, 
     * options={"description"="Détails d'un utilisateur", "permission"="USER:ADMIN:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $user = null;
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $user = $this->userRepository->findOneByUuid($data->uuid);
            }
            return $this->json($user, 200, [], ['groups' => ["user", "file", "photo"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
        return $this->json($user, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_user_admin", methods={"POST"}, 
     * options={"description"="Modifier un utilisateur", "permission"="USER:ADMIN:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $user = $this->userManager->update($uuid, $data);
            $response = (new JsonHelper($user, 'Utilisateur '.$user->getNom().' modifier avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
        }
        
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_user", methods={"DELETE"},
     * options={"description"="Supprimer un utilisateur", "permission"="USER:ADMIN:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $user = $this->userManager->delete($uuid);
            $response = (new JsonHelper($user, 'Utilisateur'. $user->getNom() .' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["user", "file", "photo"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["user", "file", "photo"]]);
    }
}