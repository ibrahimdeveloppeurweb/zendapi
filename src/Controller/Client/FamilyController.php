<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ContraintManager;
use App\Manager\Client\FamilyManager;
use App\Repository\Client\FamilyRepository;
use App\Helpers\AgencyHelper;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route(path="/api/private/agency/family")
 */
class FamilyController extends AbstractController
{
    private $familyManager;
    private $familyRepository;
    private $contraintManager;

    public function __construct(
        FamilyManager $familyManager,
        FamilyRepository $familyRepository,
        ContraintManager $contraintManager
    ) {
        $this->familyManager = $familyManager;
        $this->familyRepository = $familyRepository;  
        $this->contraintManager = $contraintManager;  
    }

    /**
     * @Route("/", name="index_family", methods={"GET"}, 
     * options={"description"="Liste des familles", "permission"="FAMILY:LIST"})
     */
    public function index()
    {
        $familys = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $familys = $this->familyRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['family', "default"]]);
        }
        return $this->json($familys, 200, [], ['groups' => ['family', "default"]]);        
    }

    /**
     * @Route("/new", name="new_family", methods={"POST"}, 
     * options={"description"="Ajouter une famille", "permission"="FAMILY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $family = $this->familyManager->create($data, $agency);
            $response = (new JsonHelper($family, 'Ajout de produit enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['family','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['family','default']]);
    }

    /**
     * @Route("/show", name="family_show", methods={"GET"}, 
     * options={"description"="Details d'une famille", "permission"="FAMILY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $family = $this->familyRepository->findOneByUuid($data->uuid);
            if(!$family){
                $response = (new JsonHelper($family, 'Family introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['family', "default"]]);
            }else{
                $response = (new JsonHelper($family, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['family', "default"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['family', "default"]]);
        }
        return $this->json($family, 200, [], ['groups' => ['family', "default"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_famille", methods={"POST"},
     * options={"description"="Modifier une famille", "permission"="FAMILY:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $data = json_decode($request->getContent());
        $family = $this->familyManager->update($data, $uuid);
        $this->getDoctrine()->getManager()->flush();
        $response = (new JsonHelper($family, 'famille modifié avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['family', "default"]]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_famille", methods={"DELETE"},
     * options={"description"="Supprimer une famille", "permission"="FAMILY:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->familyManager->delete($uuid, $agency);           
            $response = (new JsonHelper(null, 'Famille  supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['family', "default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['family', "default"]]);
    }
}