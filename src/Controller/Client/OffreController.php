<?php

namespace App\Controller\Client;

use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\OffreManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\OffreRepository;
use App\Repository\Client\ReservationRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/offre")
 */
class OffreController extends AbstractController
{
    private $offreManager;
    private $userRepository;
    private $offreRepository;
    private $contraintManager;
    private $reservationRepository;
    public function __construct(
        OffreManager $offreManager,
        UserRepository $userRepository,
        OffreRepository $offreRepository,
        ContraintManager $contraintManager,
        ReservationRepository $reservationRepository
    ) {
        $this->offreManager = $offreManager;
        $this->userRepository = $userRepository;
        $this->offreRepository = $offreRepository;
        $this->contraintManager = $contraintManager;
        $this->reservationRepository = $reservationRepository;
    }

    /**
     * @Route("/", name="index_Offre", methods={"GET"}, 
     * options={"description"="Liste des offres", "permission"="OFFRE:LIST"})
     */
    public function index(Request $request)
    {
        $offres = [];
        
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            if (isset($data->type) && TypeVariable::is_not_null($data->type)) {
                $offres = $this->offreRepository->findBy(["agency" => $agency,"type" => $data->type], ["createdAt" => "DESC"]); 
            }else {
                $offres = $this->offreRepository->findBy(["agency" => $agency,"status" => $data->status], ["createdAt" => "DESC"], 10);
            }
            
          
           
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['offre:list']]);
        }
        return $this->json($offres, 200, [], ['groups' => ['offre:list', 'file', 'folder']]);

    }
    


    /**
     * @Route("/show", name="Offre_show", methods={"GET"}, 
     * options={"description"="Détails d'une offfre", "permission"="OFFRE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $Offre = null;
        try {
            if ((isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && 
            (isset($data->reservation) && TypeVariable::is_not_null($data->reservation)))) {
             $Offre = $this->offreRepository->findOneByUuid($data->uuid);               
            }
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $Offre = $this->offreRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $Offre = $user->getOffre();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['offre']]);
        }
        return $this->json($Offre, 200, [], ['groups' => ['offre', 'file', 'folder']]);
    }

    /**
     * @Route("/new", name="new_Offre_new_new", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau propriétaire", "permission"="OFFRE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = json_decode($request->getContent());
            $Offre = $this->offreManager->create($data, $agency);
        
            $response = (new JsonHelper($Offre, 'Proprietaire ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['offre', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['offre', 'file', 'folder']]);
    }

    /**
     * @Route("/{Offre}/edit", name="edit_Offre", methods={"POST"}, 
     * options={"description"="Modifier une offfre", "permission"="OFFRE:EDIT"})
     */
    public function edit(Request $request, $Offre)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $Offre = $this->offreManager->update($data, $agency);
            $response = (new JsonHelper($Offre, 'Modifier avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['offre', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['offre', 'file', 'folder','default']]);
    }

    /**
     * @Route("/{Offre}/delete", name="delete_Offre", methods={"DELETE"}, 
     * options={"description"="Supprimer une offfre", "permission"="OFFRE:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $agency = AgencyHelper::agency($this->getUser());
        $check = $this->offreRepository->findOneBy(['agency' => $agency, 'uuid' => $data->Offre]);
        try {
            $nom =  '';
            $this->offreManager->delete($data->Offre, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Le propriétaire ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['offre', 'photo']]);
        }
        return $this->json($response, 200, []);
    }
}
