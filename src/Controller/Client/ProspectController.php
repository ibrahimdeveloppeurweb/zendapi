<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ProspectManager;
use App\Repository\Extra\CityRepository;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Extra\CommonRepository;
use App\Repository\Extra\CountryRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Extra\NeighborhoodRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/prospect")
 */
class ProspectController extends AbstractController
{
    private $userRepository;
    private $cityRepository;
    private $commonRepository;
    private $prospectManager;
    private $contraintManager;
    private $countryRepository;
    private $prospectRepository;
    private $neighborhoodRepository;
    public function __construct(
        UserRepository $userRepository,
        CityRepository $cityRepository,
        ProspectManager $prospectManager,
        CommonRepository $commonRepository,
        ContraintManager $contraintManager,
        CountryRepository $countryRepository,
        ProspectRepository $prospectRepository,
        NeighborhoodRepository $neighborhoodRepository
    )
    {
        $this->userRepository = $userRepository;
        $this->cityRepository = $cityRepository;
        $this->prospectManager = $prospectManager;
        $this->commonRepository = $commonRepository;
        $this->contraintManager = $contraintManager;
        $this->countryRepository = $countryRepository;
        $this->prospectRepository = $prospectRepository;
        $this->neighborhoodRepository = $neighborhoodRepository;
    }

    /**
     * @Route("/", name="index_prospect", methods={"GET"},
     * options={"description"="Liste des prospects", "permission"="PROSPECT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $prospects = [];
        $city = null;
        $common = null;
        $country = null;
        $neighborhood = null;

            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            if (isset($data->city) && TypeVariable::is_not_null($data->city)){
                $city = $this->cityRepository->findOneByUuid($data->city); 
            }
            if (isset($data->common) && TypeVariable::is_not_null($data->common)){
                $common = $this->commonRepository->findOneByUuid($data->common); 
            }
            if (isset($data->neighborhood) && TypeVariable::is_not_null($data->neighborhood)){
                $neighborhood = $this->neighborhoodRepository->findOneByUuid($data->neighborhood); 
            }
            // if (isset($data->country) && TypeVariable::is_not_null($data->country)){
            //     $country = $this->countryRepository->findOneByUuid($data->country); 
            // }
            
            $prospects = $this->prospectRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
            return $this->json($prospects, 200, [], ['groups' => ['prospect','file','folder']]);

    }

    /**
     * @Route("/new", name="new_prospect_new", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau prospect", "permission"="PROSPECT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $prospect = $this->prospectManager->create($content, $agency, null);
            $response = (new JsonHelper($prospect, 'le prospect '.$prospect->getNom().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/convertir", name="convertir_prospect_customer", methods={"POST"}, 
     * options={"description"="convertir un prospect en client", "permission"="PROSPECT:CONVERTIR"})
     */
    public function convertir(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $prospect = $this->prospectManager->convertir($content, $agency, null);
            $response = (new JsonHelper($prospect, 'le prospect '.$prospect->getNom().' a été convertir avec succès en client', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/{prospect}/edit", name="edit_prospect", methods={"POST"}, 
     * options={"description"="Modifier un prospect", "permission"="PROSPECT:EDIT"})
    */
    public function edit(Request $request, $prospect)
    {  
        try {
            $data = \json_decode($request->getContent());
            $prospect = $this->prospectManager->update($prospect, $data);
            $response = (new JsonHelper($prospect, 'le prospect '.$prospect->getNom().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['prospect', 'default']]);
    }

    /**
     * @Route("/show", name="show_prospect", methods={"GET"},
     * options={"description"="Détails d'un prospect", "permission"="PROSPECT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $prospect = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $prospect = $this->prospectRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $prospect = $user->getProspect();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect']]);
        }
        return $this->json($prospect, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/{prospect}/delete", name="delete_prospect", methods={"DELETE"}, 
     * options={"description"="Supprimer un prospect", "permission"="PROSPECT:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->prospectRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->prospect]);
        try {
            $nom = $check ? $check->getNom() : '';
            $this->prospectManager->delete($data->prospect, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Le prospect ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }

    /**
     * @Route("/assigner", name="assigner_prospect", methods={"POST"},
     * options={"description"="Assigner un prospect a un agent", "permission"="ASSIGNER:SHOW"})
     */
    public function assigner(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $prospect = $this->prospectManager->assigner($data, $agency);
            $response = (new JsonHelper($prospect, 'le prospect '.$prospect->getNom().' a ete assigner avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/migrer", name="migrer_prospect", methods={"POST"},
     * options={"description"="Faire migrer un prospect d'etape", "permission"="MIGRER:SHOW"})
     */
    public function migrer(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $prospect = $this->prospectManager->migrer($data);
            $response = (new JsonHelper($prospect, 'le prospect '.$prospect->getNom().' a ete migrer avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/abonner", name="abonner_prospect", methods={"POST"},
     * options={"description"="s'abonner sur prospect", "permission"="ABONNER:PROSPECT"})
     */
    public function abonner(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $prospect = $this->prospectManager->abonner($data);
            $response = (new JsonHelper($prospect, 'Vous etes abonner a'.$prospect->getNom().'avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/archiver", name="archiver_prospect", methods={"POST"},
     * options={"description"="archiver un prospect", "permission"="ARCHIVER:PROSPECT"})
     */
    public function archiver(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $prospect = $this->prospectManager->archiver($data);
            $response = (new JsonHelper($prospect, 'Vous avez archiver a'.$prospect->getNom().'avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }
}
