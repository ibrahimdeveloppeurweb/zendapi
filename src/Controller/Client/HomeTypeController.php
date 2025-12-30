<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\HomeTypeManager;
use App\Manager\Client\ContraintManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\HomeTypeRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/home/type")
 */
class HomeTypeController extends AbstractController
{
    private $homeTypeManager;
    private $contraintManager;
    private $homeTypeRepository;
    public function __construct(
        HomeTypeManager $homeTypeManager,
        ContraintManager $contraintManager,
        HomeTypeRepository $homeTypeRepository
    ) {
        $this->homeTypeManager = $homeTypeManager;
        $this->contraintManager = $contraintManager;
        $this->homeTypeRepository = $homeTypeRepository;
    }

    /**
     * @Route("/", name="index_home_type", methods={"GET"}, 
     * options={"description"="Liste des types de maisons", "permission"="HOME:TYPE:LIST"})
     */
    public function index()
    {
        $homeTypes = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif(AgencyHelper::agency($this->getUser()));
            $homeTypes = $this->homeTypeRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['homeType']]);
        }
        return $this->json($homeTypes, 200, [], ['groups' => ['homeType','file','folder']]);   
    }

    /**
     * @Route("/new", name="new_home_type", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau type de maison", "permission"="HOME:TYPE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $homeType = $this->homeTypeManager->create($data, $agency);
            $response = (new JsonHelper($homeType, 'Ajouter avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['homeType','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['homeType', 'photo', 'folder']]);
    }

    /**
     * @Route("/{homeType}/edit", name="edit_home_type", methods={"POST"}, 
     * options={"description"="Modifier un type de maison", "permission"="HOME:TYPE:EDIT"})
     */
    public function edit(Request $request, $homeType)
    {
        try {
            $data = \json_decode($request->getContent());
            $homeType = $this->homeTypeManager->update($data, $homeType);
            $response = (new JsonHelper($homeType, 'Modifier avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['homeType','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['homeType', 'photo', 'folder']]);
    }

    /**
     * @Route("/{homeType}/delete", name="delete_home_type", methods={"DELETE"}, 
     * options={"description"="Supprimer un type de maison", "permission"="HOME:TYPE:DELETE"})
     */
    public function delete($homeType)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $homeType = $this->homeTypeManager->delete($homeType, $agency);
            $response = (new JsonHelper($homeType, 'Supprimé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['homeType','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['homeType', 'photo', 'folder']]);
    }
}