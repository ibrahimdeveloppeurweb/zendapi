<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Manager\Extra\CountryManager;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/admin/country")
 */
class CountryController extends AbstractController
{
    private $countryManager;
    private $countryRepository;
    public function __construct(
        CountryManager $countryManager,
        CountryRepository $countryRepository
    ){
        $this->countryManager = $countryManager;
        $this->countryRepository = $countryRepository;
    }

    /**
     * @Route("/", name="index_country", methods={"GET"}, 
     * options={"description"="Liste des pays"})
     */
    public function index()
    {
        $countrys = $this->countryRepository->findBy([], ['nom' => 'ASC'], 400);
        return $this->json($countrys, 200, [], ['groups' => ['country']]);
    }

    /**
     * @Route("/new", name="new_country", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau pays"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $country = $this->countryManager->create($data);
            $response = (new JsonHelper($country, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['country']]);
        }
        return $this->json($response, 200, [], ['groups' => ['country']]);
    }

    /**
     * @Route("/show", name="show_country", methods={"GET"}, 
     * options={"description"="Détails d'un pays"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $country = null;
        try {
            if(isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $country = $this->countryRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['country']]);
        }
        return $this->json($country, 200, [], ['groups' => ['country']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_country", methods={"POST"}, 
     * options={"description"="Modifier un pays"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $country = $this->countryManager->update($data, $uuid);
            $response = (new JsonHelper($country, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['country']]);
        }
        
        return $this->json($response);
    }
}