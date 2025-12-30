<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Repository\Extra\CityRepository;
use App\Manager\Extra\NeighborhoodManager;
use App\Repository\Extra\CommonRepository;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Extra\NeighborhoodRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/admin/neighborhood")
 */
class NeighborhoodController extends AbstractController
{
    private $cityRepository;
    private $commonRepository;
    private $countryRepository;
    private $neighborhoodManager;
    private $neighborhoodRepository;

    public function __construct(
        CityRepository $cityRepository,
        CommonRepository $commonRepository,
        CountryRepository $countryRepository,
        NeighborhoodManager $neighborhoodManager,
        NeighborhoodRepository $neighborhoodRepository
    ) {
        $this->cityRepository = $cityRepository;
        $this->commonRepository = $commonRepository;
        $this->countryRepository = $countryRepository;
        $this->neighborhoodManager = $neighborhoodManager;
        $this->neighborhoodRepository = $neighborhoodRepository;
    }

    /**
     * @Route("/", name="index_neighborhood", methods={"GET"}, 
     * options={"description"="Liste des villes"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $country = null;
        $city = null;
        if (isset($data->country) && TypeVariable::is_not_null($data->country)) {
            $country = $this->countryRepository->findOneByUuid($data->country);
        }
        if (isset($data->city) && TypeVariable::is_not_null($data->city)) {
            $city = $this->cityRepository->findOneByUuid($data->city);
        }
        if (isset($data->common) && TypeVariable::is_not_null($data->common)) {
            $city = $this->commonRepository->findOneByUuid($data->common);
        }
        $neighborhoods = $this->neighborhoodRepository->findByParent($country, $city);
        return $this->json($neighborhoods, 200, [], ['groups' => ['neighborhood']]);
    }

    /**
     * @Route("/new", name="new_neighborhood", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle ville"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $neighborhood = $this->neighborhoodManager->create($data);
            $response = (new JsonHelper($neighborhood, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['neighborhood', "common"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['neighborhood', 'common']]);
    }

    /**
     * @Route("/show", name="show_neighborhood", methods={"GET"}, 
     * options={"description"="Détails d'un quartier"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $neighborhood = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $neighborhood = $this->neighborhoodRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['neighborhood']]);
        }
        return $this->json($neighborhood, 200, [], ['groups' => ['neighborhood', 'common']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_neighborhood", methods={"PUT"}, 
     * options={"description"="Modifier un quartier"})
     */
    public function update(Request $request, $uuid)
    {
        try {
            
            $data = \json_decode($request->getContent());
            $neighborhood = $this->neighborhoodManager->edit($uuid, $data );
            $response = (new JsonHelper($neighborhood, ' quartier modifier avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['neighborhood']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['neighborhood']]);
    }
    
    /**
     * @Route("/{uuid}/delete", name="delete_neighborhood", methods={"DELETE"},
     * options={"description"="Supprimer un quartier"})
     */
    public function delete($uuid): Response
    {
        try {
            $this->neighborhoodManager->delete($uuid);  
            $response = (new JsonHelper(null, "Quartier supprimée avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['neighborhood']]);
        }
        return $this->json($response, 200, [], ['groups' => ['neighborhood']]);
    }

}