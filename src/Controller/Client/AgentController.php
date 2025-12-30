<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\AgentManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\AgentRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/agent")
 */
class AgentController extends AbstractController
{
    private $agentManager;
    private $userRepository;
    private $agentRepository;
    private $contraintManager;
    public function __construct(
        AgentManager $agentManager,
        UserRepository $userRepository,
        AgentRepository $agentRepository,
        ContraintManager $contraintManager
    )  {
        $this->agentManager = $agentManager;
        $this->userRepository = $userRepository;
        $this->agentRepository = $agentRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_agent", methods={"GET"},
     * options={"description"="Liste des agents", "permission"="AGENT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agents = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $agents = $this->agentManager->agentList($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agent']]);
        }
        return $this->json($agents, 200, [], ['groups' => ['agent','file','folder']]);   
    }

    /**
     * @Route("/new", name="new_agent_new", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau agent", "permission"="AGENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $agent = $this->agentManager->create($content, $agency, null);
            $response = (new JsonHelper($agent, 'Agent '.$agent->getNom().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agent', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agent', 'file', 'folder']]);
    }

    /**
     * @Route("/{agent}/edit", name="edit_agent", methods={"POST"}, 
     * options={"description"="Modifier un agent", "permission"="AGENT:EDIT"})
    */
    public function edit(Request $request, $agent)
    {  
        try {
            $data = \json_decode($request->getContent());
            $agent = $this->agentManager->update($agent, $data);
            $response = (new JsonHelper($agent, 'Agent '.$agent->getNom().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agent', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['agent', 'default']]);
    }

    /**
     * @Route("/show", name="show_agent", methods={"GET"},
     * options={"description"="Détails d'un agent", "permission"="AGENT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agent = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $agent = $this->agentRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $agent = $user->getAgent();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agent']]);
        }
        return $this->json($agent, 200, [], ['groups' => ['agent', 'file', 'folder']]);
    }

    /**
     * @Route("/{agent}/delete", name="delete_agent", methods={"DELETE"}, 
     * options={"description"="Supprimer un agent", "permission"="AGENT:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->agentRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->agent]);
        try {
            $nom = $check ? $check->getNom() : '';
            $this->agentManager->delete($data->agent, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Le agent ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agent', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }
}
