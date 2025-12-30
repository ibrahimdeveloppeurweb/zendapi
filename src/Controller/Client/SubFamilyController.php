<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\SubFamilyManager;
use App\Repository\Client\SubFamilyRepository;
use App\Repository\Client\FamilyRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route(path="/api/private/agency/sub/family")
 */
class SubFamilyController extends AbstractController
{
    private $subFamilyManager;
    private $subFamilyRepository;
    private $contraintManager;
    private $familyRepository;

    public function __construct(
        SubFamilyManager $subFamilyManager,
        FamilyRepository $familyRepository,
        SubFamilyRepository $subFamilyRepository,
        ContraintManager $contraintManager
    ) {
        $this->subFamilyManager = $subFamilyManager;
        $this->familyRepository = $familyRepository;
        $this->subFamilyRepository = $subFamilyRepository;  
        $this->contraintManager = $contraintManager;  
    }

    /**
     * @Route("/", name="index_sub_family", methods={"GET"}, 
     * options={"description"="Liste des sous familles", "permission"="SUBFAMILY:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $subFamilys = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());  
            $family = null;
            if (isset($data->family) && $data->family !== "null" && $data->family !== null && $data->family !== 'undefined') {
                $family = $this->familyRepository->findOneByUuid($data->family);               
            }
            if ($family) {
                $subFamilys = $this->subFamilyRepository->findBy(['family' => $family], ['id' => 'DESC']);
                return $this->json($subFamilys, 200, [], ['groups' => [ 'sub-family','default']]);
            }
            $subFamilys = $this->subFamilyRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 20);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sub-family','default']]);
        }
        return $this->json($subFamilys, 200, [], ['groups' => ['sub-family','default']]);     
    }

    /**
     * @Route("/new", name="new_sub_family", methods={"POST"}, 
     * options={"description"="Ajouter une sous-famille", "permission"="SUBFAMILY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $subFamily = $this->subFamilyManager->create($data, $agency);
            $response = (new JsonHelper($subFamily, 'Ajout de sous-famille enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sub-family','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['sub-family','default']]);
    }

    /**
     * @Route("/show", name="sub_family_show", methods={"GET"}, 
     * options={"description"="Details d'une sous-famille", "permission"="SUBFAMILY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $subFamily = $this->subFamilyRepository->findOneByUuid($data->uuid);
            if(!$subFamily){
                $response = (new JsonHelper($subFamily, 'SubFamily introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['sub-family']]);
            }else{
                $response = (new JsonHelper($subFamily, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['sub-family']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sub-family']]);
        }
        return $this->json($subFamily, 200, [], ['groups' => ['sub-family','photo']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_sub_family", methods={"POST"},
     * options={"description"="Modifier une sous-famille", "permission"="SUBFAMILY:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $data = json_decode($request->getContent());
        $subFamily = $this->subFamilyManager->update($data, $uuid);
        $this->getDoctrine()->getManager()->flush();
        $response = (new JsonHelper($subFamily, 'sous-famille modifié avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['sub-family', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_sub_family", methods={"DELETE"},
     * options={"description"="Supprimer une sous-famille", "permission"="SUBFAMILY:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->subFamilyManager->delete($uuid, $agency);
            $response = (new JsonHelper(null, 'La sous-famille a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sub-family']]);
        }
        return $this->json($response, 200, [], ['groups' => ['sub-family']]);
    }
}