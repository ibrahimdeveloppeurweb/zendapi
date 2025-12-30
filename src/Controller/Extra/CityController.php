<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Manager\Extra\CityManager;
use App\Repository\Extra\CityRepository;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route(path="/admin/city")
 */
class CityController extends AbstractController
{
    private $cityManager;
    private $cityRepository;
    private $countryRepository;
    public function __construct(
        CityManager $cityManager,
        CityRepository $cityRepository,
        CountryRepository $countryRepository
    ) {
        $this->cityManager = $cityManager;
        $this->cityRepository = $cityRepository;
        $this->countryRepository = $countryRepository;
    }

    /**
     * @Route("/", name="index_city", methods={"GET"}, 
     * options={"description"="Liste des villes"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $country = null;
        if (isset($data->country) && TypeVariable::is_not_null($data->country)) {
            $country = $this->countryRepository->findOneByUuid($data->country);
        }
        if($country){
            $citys = $this->cityRepository->findBy(["country" => $country], ['libelle' => 'ASC'], 400);
            return $this->json($citys, 200, [], ['groups' => ['city']]);
        }
        $citys = $this->cityRepository->findBy([], ['libelle' => 'ASC'], 400);
        return $this->json($citys, 200, [], ['groups' => ['city']]);
    }

    /**
     * @Route("/new", name="new_city", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle ville"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $city = $this->cityManager->create($data);
            $response = (new JsonHelper($city, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['city']]);
        }
        return $this->json($response, 200, [], ['groups' => ['city']]);
    }

    /**
     * @Route("/show", name="show_city", methods={"GET"}, 
     * options={"description"="Détails d'une ville"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $city = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $city = $this->cityRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['city']]);
        }
        return $this->json($city, 200, [], ['groups' => ['city']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_city", methods={"POST"}, 
     * options={"description"="Modifier une ville", "permission"="CITY:EDIT"})
     */
    public function update(Request $request, $uuid): Response
    {
        try {
            $data = \json_decode($request->getContent());
            $city = $this->cityManager->edit($uuid, $data);
            $response = (new JsonHelper($city, "ville modifiée avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['city']]);
        }
        return $this->json($response, 200, [], ['groups' => ['city']]);
    }
}