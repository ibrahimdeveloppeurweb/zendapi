<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\TunnelManager;
use App\Repository\Client\TunnelRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Manager\Client\TunnelProspectionManager;
use App\Repository\Client\TunnelProspectionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/tunnel")
 */
class TunnelController extends AbstractController
{
    private $tunnelManager;
    private $tunnelRepository;
    public function __construct(
        TunnelManager $tunnelManager,
        TunnelRepository $tunnelRepository
    )
    {
        $this->tunnelManager = $tunnelManager;
        $this->tunnelRepository = $tunnelRepository; 
    }

    /**
     * @Route("/", name="index_tunnel", methods={"GET"}, 
     * options={"description"="Liste du tunnels de prospection", "permission"="TUNNEL:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());

        if (isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $tunnels = $this->tunnelRepository->findBy(['type' => $data->type, 'agency' => $agency], ['createdAt' => 'DESC'], 10);
            return $this->json($tunnels, 200, [], ['groups' => ['tunnel']]);
        }
        
        $tunnels = $this->tunnelRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($tunnels, 200, [], ['groups' => ['tunnel']]);
    }

    /**
     * @Route("/new", name="new_tunnel", methods={"POST"}, 
     * options={"description"="Ajouter  le tunnel de prospection", "permission"="TUNNEL:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $tunnel = $this->tunnelManager->create($data, $agency);
            $response = (new JsonHelper($tunnel, 'Ajout de tunnel de prospection enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tunnel','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tunnel','default']]);
    }

    /**
     * @Route("/{tunnel}/edit", name="edit_tunnel", methods={"POST"}, 
     * options={"description"="Modifier le tunnel de prospection", "permission"="TUNNEL:EDIT"})
    */
    public function edit(Request $request, $tunnel)
    {  
        try {
            $data = \json_decode($request->getContent());
            $tunnel = $this->tunnelManager->update($data, $tunnel);
            $response = (new JsonHelper($tunnel, 'le tunnel de prospection modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tunnel', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => 'default']);
    }

    /**
     * @Route("/show", name="show_tunnel", methods={"GET"},
     * options={"description"="Détails ddu tunnel de prospection", "permission"="TUNNEL:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tunnel = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $tunnel = $this->tunnelRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tunnel']]);
        }
        return $this->json($tunnel, 200, [], ['groups' => ['tunnel', 'file', 'folder']]);
    }

    /**
     * @Route("/{tunnel}/delete", name="delete_tunnel", methods={"DELETE"}, 
     * options={"description"="Supprimer le tunnel de prospection", "permission"="TUNNEL:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->tunnelRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->tunnel]);
        try {
            $this->tunnelManager->delete($check, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'tunnel de prospection supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tunnel', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }
}