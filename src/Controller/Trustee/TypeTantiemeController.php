<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\TypeTantiemeManager;
use App\Repository\Trustee\TrusteeRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/typetantieme")
 */
class TypeTantiemeController extends AbstractController
{
    private $em;
    private $typeTantiemeManager;
    private $trusteeRepository;

    public function __construct(
        TypeTantiemeManager $typeTantiemeManager,
        TrusteeRepository $trusteeRepository,
        EntityManagerInterface $em
    ) {
        $this->typeTantiemeManager = $typeTantiemeManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_type_tantieme_trustee", methods={"GET"},
     * options={"description"="Liste des types de millièmes", "permission"="TANTIEME:TYPE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $typeTantiemes = [];

        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                           ->findOneByUuid($data->syndic);
        }

        if(TypeVariable::is_not_null($trustee)){
            $typeTantiemes = $this->typeTantiemeManager->read($trustee);
            return $this->json($typeTantiemes, 200, [], ['groups' => ['default', 'tantieme-type']]);
        }
        //$agency = AgencyHelper::agency($this->getUser());

        $typeTantiemes = $this->typeTantiemeManager->read(null);
        return $this->json($typeTantiemes, 200, [], ['groups' => ['default', 'tantieme-type']]);
    }

    /**
     * @Route("/{typeTantiemeUuid}/show", name="show_type_tantieme", methods={"GET"}, 
     * options={"description"="Détails d'un type de millième", "permission"="TANTIEME:TYPE:SHOW"})
     */
    public function show($typeTantiemeUuid)
    {
        try {
            $typeTantieme = $this->typeTantiemeManager->readOne($typeTantiemeUuid);
            $response = (new JsonHelper($typeTantieme, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme-type', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme-type', 'default']]);
    }

    /**
     * @Route("/new", name="new_type_tantieme", methods={"POST"}, 
     * options={"description"="Ajouter de nouveaux types de millièmes", "permission"="TANTIEME:TYPE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $typeTantieme = $this->typeTantiemeManager->create($data, $agency);
            $response = (new JsonHelper($typeTantieme, 'Le type de tantieme '.$typeTantieme->getLibelle().' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme-type', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme-type', 'default']]);
    }

    /**
     * @Route("/edit", name="edit_type_tantieme", methods={"POST"}, 
     * options={"description"="Modifier des types de millièmes", "permission"="TANTIEME:TYPE:EDIT"})
     */
    public function edit(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $typeTantieme = $this->typeTantiemeManager->update($data, $agency);
            $response = (new JsonHelper($typeTantieme, 'Le type de tantieme '.$typeTantieme->getLibelle().' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme-type', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme-type', 'default']]);
    }

    /**
     * @Route("/{typeTantiemeUuid}/delete", name="delete_type_tantieme", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer un type de millième", "permission"="TANTIEME:TYPE:DELETE"})
     */
    public function delete($typeTantiemeUuid)
    {
        try {
            $code = $this->typeTantiemeManager->delete($typeTantiemeUuid);
            $response = (new JsonHelper(true, 'Le type de tantieme ' . $code . ' a été supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tantieme-type', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tantieme-type', 'default']]);
    }

    
}