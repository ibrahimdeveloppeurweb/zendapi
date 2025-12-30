<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\SousFamilleManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Client\FamilleRepository;
use App\Repository\Client\SousFamilleRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/sous/famille")
 */
class SousFamilleController extends AbstractController
{
    private $familleManager;
    private $contraintManager;
    private $familleRepository;
    private $sousFamilleRepository;

    public function __construct(
        SousFamilleManager $familleManager,
        ContraintManager $contraintManager,
        familleRepository $FamilleRepository,
        SousFamilleRepository $sousFamilleRepository
    ) {
        $this->familleManager = $familleManager;
        $this->contraintManager = $contraintManager;  
        $this->familleRepository = $FamilleRepository;  
        $this->sousFamilleRepository = $sousFamilleRepository;  
    }

    /**
     * @Route("/", name="index_sous_famille", methods={"GET"}, 
     * options={"description"="Liste des sous familles", "permission"="SOUS:FAMILLE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $sousFamilles = [];
        $famille = null;
        $agency = AgencyHelper::agency($this->getUser());
        $this->contraintManager->actif($agency);
       
        if (isset($data->famille) && TypeVariable::is_not_null($data->famille)){
            $famille = $this->familleRepository->findOneByUuid($data->famille); 
        }
        if ($famille){
            $sousFamilles = $this->sousFamilleRepository->findBy(['agency' => $agency, 'famille' => $famille], ['id' => 'DESC'], 10);
            return $this->json($sousFamilles, 200, [], ['groups' => ['sous-famille', "default"]]);     
        }

        $sousFamilles = $this->sousFamilleRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
        return $this->json($sousFamilles, 200, [], ['groups' => ['sous-famille', "default"]]);       
    }

    /**
     * @Route("/new", name="new_sous_famille", methods={"POST"}, 
     * options={"description"="Ajouter une sous famille", "permission"="SOUS:FAMILLE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $famille = $this->familleManager->create($data, $agency);
            $response = (new JsonHelper($famille, 'Ajout de famille enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sous-famille','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['sous-famille','default']]);
    }

    /**
     * @Route("/show", name="sous_famille_show", methods={"GET"}, 
     * options={"description"="Details d'une sous famille", "permission"="SOUS:FAMILLE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $famille = $this->sousFamilleRepository->findOneByUuid($data->uuid);
            if(!$famille){
                $response = (new JsonHelper($famille, 'Famille introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['sous-famille', "default"]]);
            }else{
                $response = (new JsonHelper($famille, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['sous-famille', "default"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sous-famille', "default"]]);
        }
        return $this->json($famille, 200, [], ['groups' => ['sous-famille', "default"]]);
    }

    /**
     * @Route("/{uuid}/edit", name="sous_edit_famille", methods={"POST"},
     * options={"description"="Modifier une sous famille", "permission"="SOUS:FAMILLE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        $data = json_decode($request->getContent());
        $famille = $this->familleManager->update($data, $uuid);
        $this->getDoctrine()->getManager()->flush();
        $response = (new JsonHelper($famille, 'famille modifié avec succès', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], ['groups' => ['sous-famille', "default"]]);
    }

    /**
     * @Route("/{uuid}/delete", name="sous_delete_famille", methods={"DELETE"},
     * options={"description"="Supprimer une sous famille", "permission"="SOUS:FAMILLE:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->familleManager->delete($uuid, $agency);           
            $response = (new JsonHelper(null, 'Famille  supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['sous-famille', "default"]]);
        }
        return $this->json($response, 200, [], ['groups' => ['sous-famille', "default"]]);
    }
}