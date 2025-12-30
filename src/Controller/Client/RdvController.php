<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\RdvManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\RdvRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/rdv")
 */
class RdvController extends AbstractController
{
    private $rdvManager;
    private $rdvRepository;
    private $userRepository;
    private $contraintManager;
    public function __construct(
        RdvManager $rdvManager,
        RdvRepository $rdvRepository,
        UserRepository $userRepository,
        ContraintManager $contraintManager
    ){
        $this->rdvManager = $rdvManager;
        $this->rdvRepository = $rdvRepository;
        $this->userRepository = $userRepository;
        $this->contraintManager = $contraintManager;
    }

    /**
     * @Route("/", name="index_rdv", methods={"GET"},
     * options={"description"="Liste des rendez-vous", "permission"="RDV:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $rdvs = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $rdvs = $this->rdvManager->rdvList($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rdv','photo','file','folder', 'default']]);
        }
        return $this->json($rdvs, 200, [], ['groups' => ['rdv','photo','file','folder', 'default']]);   
    }

    /**
     * @Route("/new", name="new_rdv", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau rendez-vous", "permission"="RDV:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $rdv = $this->rdvManager->create($content, $agency, null);
            $response = (new JsonHelper($rdv, 'Rendez-vous '.$rdv->getMotif().' a été programmer avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rdv', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['rdv','photo', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{rdv}/edit", name="edit_rdv", methods={"POST"}, 
     * options={"description"="Modifier un rendez-vous", "permission"="RDV:EDIT"})
    */
    public function edit(Request $request, $rdv)
    {  
        try {
            $data = \json_decode($request->getContent());
            $rdv = $this->rdvManager->update($rdv, $data);
            $response = (new JsonHelper($rdv, 'Rendez-vous '.$rdv->getObjet().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rdv', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['rdv','photo', 'default']]);
    }

    /**
     * @Route("/show", name="show_rdv", methods={"GET"},
     * options={"description"="Détails d'un rendez-vous", "permission"="RDV:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $rdv = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $rdv = $this->rdvRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $rdv = $user->getRdv();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rdv']]);
        }
        return $this->json($rdv, 200, [], ['groups' => ['rdv','photo', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{rdv}/delete", name="delete_rdv", methods={"DELETE"}, 
     * options={"description"="Supprimer un rendez-vous", "permission"="RDV:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->rdvRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->rdv]);
        try {
            $nom = $check ? $check->getMotif() : '';
            $this->rdvManager->delete($data->rdv, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'activité ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['rdv', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }
}
