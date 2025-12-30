<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\EtapeManager;
use App\Repository\Client\EtapeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Manager\Client\EtapeProspectionManager;
use App\Repository\Client\EtapeProspectionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/etape")
 */
class EtapeController extends AbstractController
{
    private $etapeManager;
    private $etapeRepository;
    public function __construct(
        EtapeProspectionManager $etapeManager,
        EtapeProspectionRepository $etapeRepository
    )
    {
        $this->etapeManager = $etapeManager;
        $this->etapeRepository = $etapeRepository; 
    }

    /**
     * @Route("/", name="index_etape", methods={"GET"}, 
     * options={"description"="Liste des etapes de prospection", "permission"="ETAPE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        
        $etapes = $this->etapeRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($etapes, 200, [], ['groups' => ['etape']]);
    }

    /**
     * @Route("/new", name="new_etape", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle etape de prospection", "permission"="ETAPE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $etape = $this->etapeManager->create($data, $agency);
            $response = (new JsonHelper($etape, 'Ajout de etape de prospection enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['etape','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['etape','default']]);
    }

    /**
     * @Route("/{etape}/edit", name="edit_etape", methods={"POST"}, 
     * options={"description"="Modifier un etape de prospection", "permission"="ETAPE:EDIT"})
    */
    public function edit(Request $request, $etape)
    {  
        try {
            $data = \json_decode($request->getContent());
            $etape = $this->etapeManager->update($data, $etape);
            $response = (new JsonHelper($etape, 'le etape de prospection '.$etape->getLibelle().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['etape', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => 'default']);
    }

    /**
     * @Route("/show", name="show_etape", methods={"GET"},
     * options={"description"="Détails d'unE etape de prospection", "permission"="ETAPE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $etape = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $etape = $this->etapeRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['etape']]);
        }
        return $this->json($etape, 200, [], ['groups' => ['etape', 'file', 'folder']]);
    }

    /**
     * @Route("/{etape}/delete", name="delete_etape", methods={"DELETE"}, 
     * options={"description"="Supprimer une etape de prospection", "permission"="ETAPE:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->etapeRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->etape]);
        try {
            $nom = $check ? $check->getLibelle() : '';
            $this->etapeManager->delete($check, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'etape de prospection ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['etape', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }
}