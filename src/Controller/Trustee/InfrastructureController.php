<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\InfrastructureManager;
use App\Repository\Trustee\TrusteeRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/infrastructure")
 */
class InfrastructureController extends AbstractController
{
    private $em;
    private $infrastructureManager;
    private $trusteeRepository;

    public function __construct(
        InfrastructureManager $infrastructureManager,
        TrusteeRepository $trusteeRepository,
        EntityManagerInterface $em
    ) {
        $this->infrastructureManager = $infrastructureManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_infrastructure_trustee", methods={"GET"},
     * options={"description"="Liste des infrastructures", "permission"="INFRASTRUCTURE:TRUSTEE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $infrastructures = [];

        if(isset($data->syndic)  && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                           ->findOneByUuid($data->syndic);
        }

        if(TypeVariable::is_not_null($trustee)){
            $infrastructures = $this->infrastructureManager->read($trustee);
            return $this->json($infrastructures, 200, [], ['groups' => ['default', 'infrastructure', 'file', 'folder', 'photo', 'homeco-lot', 'houseco-lot']]);
        }
        $agency = AgencyHelper::agency($this->getUser());
       
        $infrastructures = $this->infrastructureManager->read(null,$agency);
        return $this->json($infrastructures, 200, [], ['groups' => ['default', 'infrastructure', 'file', 'folder', 'photo', 'homeco-lot', 'houseco-lot']]);
    }

    /**
     * @Route("/{infrastructureUuid}/show", name="show_infrastructure_trustee", methods={"GET"}, 
     * options={"description"="Détails d'une infrastructure", "permission"="INFRASTRUCTURE:TRUSTEE:SHOW"})
     */
    public function show($infrastructureUuid)
    {
        try {
            $infrastructure = $this->infrastructureManager->readOne($infrastructureUuid);
            $response = (new JsonHelper($infrastructure, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['infrastructure','photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['infrastructure','photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/new", name="new_infrastructure_trustee", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle infrastructure", "permission"="INFRASTRUCTURE:TRUSTEE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $infrastructure = $this->infrastructureManager->create($data);
            $response = (new JsonHelper($infrastructure, 'L\'infrastructure N°' . $infrastructure->getCode() . ' a été ajoutée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['infrastructure', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['infrastructure', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{infrastructureUuid}/edit", name="edit_infrastructure_trustee", methods={"POST"}, 
     * options={"description"="Modifier une infrastructure", "permission"="INFRASTRUCTURE:TRUSTEE:EDIT"})
     */
    public function edit(Request $request, $infrastructureUuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $infrastructure = $this->infrastructureManager->update($data, $infrastructureUuid);
            $response = (new JsonHelper($infrastructure, 'L\'infrastructure N°' . $infrastructure->getCode() . ' a été modifiée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['infrastructure', 'photo' ,'file', 'folder', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['infrastructure', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{infrastructureUuid}/delete", name="delete_infrastructure_trustee", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer une infrastructure", "permission"="INFRASTRUCTURE:TRUSTEE:DELETE"})
     */
    public function delete($infrastructureUuid)
    {
        try {
            $code = $this->infrastructureManager->delete($infrastructureUuid);
            $response = (new JsonHelper(true, 'L\'infrastructure N°' . $code . ' a été supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['infrastructure', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['infrastructure', 'default']]);
    }

    
}