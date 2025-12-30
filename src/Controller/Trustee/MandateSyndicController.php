<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\MandateSyndicManager;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\MandateSyndicRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/mandate")
 */
class MandateSyndicController extends AbstractController
{
    private $em;
    private $mandateManager;
    private $trusteeRepository;
    private $mandateRepository;

    public function __construct(
        MandateSyndicManager $mandateManager,
        TrusteeRepository $trusteeRepository,
        MandateSyndicRepository $mandateRepository,
        EntityManagerInterface $em
    ) {
        $this->mandateManager = $mandateManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->mandateRepository = $mandateRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_mandate_syndic", methods={"GET"},
     * options={"description"="Liste des mandats syndic", "permission"="MANDATE:TRUSTEE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $mandates = [];
        if(isset($data->syndic)  && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                            ->findOneByUuid($data->syndic);
        }

        if(TypeVariable::is_not_null($trustee)){
            $mandates = $this->mandateManager->read($trustee, '');
            return $this->json($mandates, 200, [], ['groups' => ['mandate-trustee', 'default','file', 'folder']]);
        }

        if(isset($data->type)  && TypeVariable::is_not_null($data->type)){
            $mandates = $this->mandateManager->read(null, $data->type);
            return $this->json($mandates, 200, [], ['groups' => ['mandate-trustee', 'default','file', 'folder']]);
        }
        //$agency = AgencyHelper::agency($this->getUser());
        $agency = AgencyHelper::agency($this->getUser());
        $mandates = $this->mandateManager->read(null, $agency);
        return $this->json($mandates, 200, [], ['groups' => ['mandate-trustee', 'default','file', 'folder']]);
    }



    /**
     * @Route("/{mandateUuid}/show", name="show_mandate_syndic", methods={"GET"}, 
     * options={"description"="Détails d'un mandat syndic", "permission"="MANDATE:TRUSTEE:SHOW"})
     */
    public function show($mandateUuid)
    {
        try {
            $mandate = $this->mandateManager->readOne($mandateUuid);
            $response = (new JsonHelper($mandate, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate-trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate-trustee', 'default']]);
    }


    /**
     * @Route("/{syndic}/{annee}/show", name="show_mandate_syndic_year", methods={"GET"}, 
     * options={"description"="Rechercher un mandat syndic par année et par syndic", "permission"="MANDATE:TRUSTEE:SHOW:YEAR"})
     */
    public function showByYear($syndic, $annee)
    {
        try {
            $mandate = null;
            $trustee = null;
            $mandate = null;
            if(isset($syndic)  && TypeVariable::is_not_null($syndic)){
                $trustee = $this->trusteeRepository
                                ->findOneByUuid($syndic);
            }

            if($trustee && $annee){
                $mandate = $this->mandateRepository
                                ->findOneBy([
                                    'trustee' => $trustee,
                                    'anneeEx' => $annee
                                ]);
                //return $this->json($mandate, 200, [], ['groups' => ['mandate-trustee', 'default','file', 'folder']]);
            }
            $response = (new JsonHelper($mandate, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate-trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate-trustee', 'default']]);
    }

    /**
     * @Route("/new", name="new_mandate_syndic", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau mandat syndic", "permission"="MANDATE:TRUSTEE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $mandate = $this->mandateManager->create($data, null);
            $response = (new JsonHelper($mandate, 'Le mandat syndic N°' . $mandate->getCode() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate-trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate-trustee', 'default']]);
    }

    /**
     * @Route("/{mandateUuid}/edit", name="edit_mandate_syndic", methods={"POST"}, 
     * options={"description"="Modifier un mandat syndic", "permission"="MANDATE:TRUSTEE:EDIT"})
     */
    public function edit(Request $request, $mandateUuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $mandate = $this->mandateManager->update($data, $mandateUuid);
            $response = (new JsonHelper($mandate, 'Le mandat syndic N°' . $mandate->getCode() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate-trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate-trustee', 'default']]);
    }

    /**
     * @Route("/validate", name="validate_mandate_syndic", methods={"POST"}, 
     * options={"description"="Valider un mandat syndic", "permission"="MANDATE:TRUSTEE:VALIDATE"})
     */
    public function validate(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $mandate = $this->mandateManager->validate( $data);
            $response = (new JsonHelper($mandate, 'Mandat validé avec succès', 'success', 200, []))->serialize();
            } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate-trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate-trustee', 'default']]);
    }

    /**
     * @Route("/{mandateUuid}/delete", name="delete_mandate_syndic", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer un mandat syndic", "permission"="MANDATE:TRUSTEE:DELETE"})
     */
    public function delete($mandateUuid)
    {
        try {
            $code = $this->mandateManager->delete($mandateUuid);
            $response = (new JsonHelper(true, 'Le mandat syndic N°' . $code . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mandate-trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mandate-trustee', 'default']]);
    }

    
}