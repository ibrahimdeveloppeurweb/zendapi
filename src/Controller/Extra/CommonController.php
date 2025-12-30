<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Manager\Extra\CommonManager;
use App\Repository\Extra\CityRepository;
use App\Repository\Extra\CommonRepository;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/admin/common")
 */
class CommonController extends AbstractController
{
    private $cityRepository;
    private $commonManager;
    private $commonRepository;
    private $countryRepository;

    public function __construct(
        CityRepository $cityRepository,
        CommonManager $commonManager,
        CommonRepository $commonRepository,
        CountryRepository $countryRepository
    ) {
        $this->cityRepository = $cityRepository;
        $this->commonManager = $commonManager;
        $this->commonRepository = $commonRepository;
        $this->countryRepository = $countryRepository;
    }

    /**
     * @Route("/", name="index_common", methods={"GET"}, 
     * options={"description"="Liste des communes"})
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
        $commons = $this->commonRepository->findByParent($country, $city);
        return $this->json($commons, 200, [], ['groups' => ['common']]);
    }

    /**
     * @Route("/new", name="new_common", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle commune"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $common = $this->commonManager->create($data);
            $response = (new JsonHelper($common, 'Ajouter avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['common']]);
        }
        return $this->json($response, 200, [], ['groups' => ['common']]);
    }

    /**
     * @Route("/show", name="show_common", methods={"GET"}, 
     * options={"description"="Détails d'une commune"})
     */
    public function show(Request $request)
    {
        $data = json_decode(json_encode($request->query->all()));
        $common = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $common = $this->commonRepository->findOneByUuid($data->uuid);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['common']]);
        }
        return $this->json($common, 200, [], ['groups' => ['common']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_common", methods={"PUT"}, 
     * options={"description"="Modifier une commune", "permission"="COMMON:EDIT"})
     */
    public function update(Request $request, $uuid): Response
    {
        try {
            $data = \json_decode($request->getContent());
            $common = $this->commonManager->edit($uuid, $data);
            $response = (new JsonHelper($common, "commune modifié avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['common']]);
        }
        return $this->json($response, 200, [], ['groups' => ['common']]);
    }


    /**
     * @Route("/{uuid}/delete", name="delete_common", methods={"DELETE"},
     * options={"description"="Supprimer une commune", "permission"="COMMON:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->commonManager->delete($uuid);
            $response = (new JsonHelper(null, 'Commune supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['common']]);
        }
        return $this->json($response, 200, []);
    }
}
