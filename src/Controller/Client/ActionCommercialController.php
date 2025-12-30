<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ActionManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\ActionRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Manager\Client\ActionCommercialManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ActionCommercialRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/action")
 */
class ActionCommercialController extends AbstractController
{
    private $actionManager;
    private $userRepository;
    private $contraintManager;
    private $actionRepository;
    private $prospectRepository;
    public function __construct(
        UserRepository $userRepository,
        ActionCommercialManager $actionManager,
        ContraintManager $contraintManager,
        ActionCommercialRepository $actionRepository,
        ProspectRepository $prospectRepository
    )  {
        $this->userRepository = $userRepository;
        $this->actionManager = $actionManager;
        $this->contraintManager = $contraintManager;
        $this->actionRepository = $actionRepository;
        $this->prospectRepository = $prospectRepository;
    }

    /**
     * @Route("/", name="index_action_commercial", methods={"GET"},
     * options={"description"="Liste des actions commercial", "permission"="ACTION:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
    
        $actions = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            if(isset($data->prospect) && TypeVariable::is_not_null($data->prospect) && $data->prospect){
                $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
                $actions = $this->actionRepository->findBy(['agency' => $agency,'prospect' => $prospect], ['createdAt' => 'DESC']);
               
                return $this->json($actions, 200, [], ['groups' => ['action','photo','file','folder', 'default']]);
            }else {
                $actions = $this->actionRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
            }
           
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['action','photo','file','folder', 'default']]);
        }
        return $this->json($actions, 200, [], ['groups' => ['action','photo','file','folder', 'default']]);   
    }

    /**
     * @Route("/new", name="new_action_commercial", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle action", "permission"="ACTION:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $action = $this->actionManager->create($content, $agency, null);
            $response = (new JsonHelper($action, 'Action commercial '.$action->getObjet().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['action', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['action','photo', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{action}/edit", name="edit_action_commercial", methods={"POST"}, 
     * options={"description"="Modifier un activité", "permission"="ACTION:EDIT"})
    */
    public function edit(Request $request, $action)
    {  
        try {
            $data = \json_decode($request->getContent());
            $action = $this->actionManager->update($action, $data);
            $response = (new JsonHelper($action, 'Action Commercial '.$action->getObjet().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['action', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['action','photo', 'default']]);
    }

    /**
     * @Route("/show", name="show_action_commercial", methods={"GET"},
     * options={"description"="Détails d'une activité", "permission"="ACTION:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $action = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $action = $this->actionRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $action = $user->getAction();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['action']]);
        }
        return $this->json($action, 200, [], ['groups' => ['action','photo', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{action}/delete", name="delete_action_commercial", methods={"DELETE"}, 
     * options={"description"="Supprimer une activité", "permission"="ACTION:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->actionRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->action]);
        try {
            $nom = $check ? $check->getObjet() : '';
            $this->actionManager->delete($data->action, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'activité ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['action', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }
}
