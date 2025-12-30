<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\TantiemeManager;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HomeCoRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/tantieme")
 */
class TantiemeController extends AbstractController
{
    private $em;
    private $tantiemeManager;
    private $trusteeRepository;
    private $homeCoRepository;

    public function __construct(
        TantiemeManager $tantiemeManager,
        TrusteeRepository $trusteeRepository,
        HomeCoRepository $homeCoRepository,
        EntityManagerInterface $em
    ) {
        $this->tantiemeManager = $tantiemeManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_tantieme_trustee", methods={"GET"},
     * options={"description"="Liste des millièmes", "permission"="TANTIEME:TRUSTEE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $homeCo = null;
        $tantiemes = [];

        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic)) $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);

        if(TypeVariable::is_not_null($trustee)){
            $tantiemes = $this->tantiemeManager->read($trustee, null);
            return $this->json($tantiemes, 200, [], ['groups' => ['default', 'tantieme', 'file', 'folder']]);
        }

        if(isset($data->homeCo)  && TypeVariable::is_not_null($data->homeCo)) $homeCo = $this->homeCoRepository->findOneByUuid($data->homeCo);

        if(TypeVariable::is_not_null($homeCo)){
            $tantiemes = $this->tantiemeManager->read(null, $homeCo);
            return $this->json($tantiemes, 200, [], ['groups' => ['default', 'tantieme', 'file', 'folder']]);
        }
        $tantiemes = $this->tantiemeManager->read(null, null);
        return $this->json($tantiemes, 200, [], ['groups' => ['default', 'tantieme', 'file', 'folder']]);
    }

    /**
     * @Route("/{tantiemeUuid}/show", name="show_tantieme_trustee", methods={"GET"}, 
     * options={"description"="Détails d'un millième", "permission"="TANTIEME:TRUSTEE:SHOW"})
     */
    public function show($tantiemeUuid)
    {
        try {
            $tantieme = $this->tantiemeManager->readOne($tantiemeUuid);
            $response = (new JsonHelper($tantieme, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme', 'default']]);
    }

    /**
     * @Route("/new", name="new_tantieme_trustee", methods={"POST"}, 
     * options={"description"="Ajouter des millièmes", "permission"="TANTIEME:TRUSTEE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $tantiemes = $this->tantiemeManager->create($data, null);
            $response = (new JsonHelper($tantiemes, 'Les tantiemes ont été ajoutées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme', 'default']]);
    }

    /**
     * @Route("/{trusteeUuid}/edit", name="edit_tantieme_trustee", methods={"POST"}, 
     * options={"description"="Modifier des millième", "permission"="TANTIEME:TRUSTEE:EDIT"})
     */
    public function edit(Request $request, $trusteeUuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $tantiemes = $this->tantiemeManager->update($data, $trusteeUuid);
            $response = (new JsonHelper($tantiemes, 'Les tantiemes ont été modifiés avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme', 'default']]);
    }

    /**
     * @Route("/{tantiemeUuid}/delete", name="delete_tantieme_trustee", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer un millième", "permission"="TANTIEME:TRUSTEE:DELETE"})
     */
    public function delete($tantiemeUuid)
    {
        try {
            $code = $this->tantiemeManager->delete($tantiemeUuid);
            $response = (new JsonHelper(true, 'Le tantieme N°' . $code . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme', 'default']]);
    }

    
}