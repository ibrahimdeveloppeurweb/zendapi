<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\TvaAccountManager;
use App\Repository\Accounting\TvaAccountRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\CountryRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/tva")
 */
class TvaAccountController extends AbstractController {

    public $tvaAccountRepository;
    public $countryRepository;
    public $tvaAccountManager;
    public $agencyRepository;

    public function __construct(
        TvaAccountRepository $tvaAccountRepository,
        CountryRepository $countryRepository,
        TvaAccountManager $tvaAccountManager,
        AgencyRepository $agencyRepository
    ) {
        $this->tvaAccountRepository = $tvaAccountRepository;
        $this->countryRepository = $countryRepository;
        $this->tvaAccountManager = $tvaAccountManager;
        $this->agencyRepository = $agencyRepository;
    }

    /**
     * @Route("/", name="index_accounting_tva", methods={"GET"}, 
     * options={"description"="Liste des comptes TVA", "permission"="ACCOUNTING:TVA:LIST"})
     */
    public function index(Request $request)
    {
        $tvas = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $pays = null;
            $agency = null;
            if (isset($data->pays) && TypeVariable::is_not_null($data->pays)) {
                $pays = $this->countryRepository->findOneByUuid($data->pays);
            }
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($pays){
                $tvas = $this->tvaAccountRepository->findBy(['pays' => $pays], ['id' => 'DESC'], 10);
                return $this->json($tvas, 200, [], ['groups' => ['tva']]);
            }
            if($agency){
                $tvas = $this->tvaAccountRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($tvas, 200, [], ['groups' => ['tva']]);
            }
            if($pays && $agency){
                $tvas = $this->tvaAccountRepository->findBy(['pays' => $pays, 'agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($tvas, 200, [], ['groups' => ['tva']]);
            }
            $tvas = $this->tvaAccountRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($tvas, 200, [], ['groups' => ['tva']]);
        }catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tva']]);
        }
        return $this->json($tvas, 200, [], ['groups' => ['tva']]);
    }
     /**
     * @Route("/new", name="new_accounting_tva", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau compte TVA", "permission"="ACCOUNTING:TVA:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $tva = $this->tvaAccountManager->create($request, $data);
            $response = (new JsonHelper($tva, 'Le compte TVA a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tva', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tva', 'file', 'folder']]);
    }


    /**
     * @Route("/{tva}/edit", name="edit_accounting_tva", methods={"POST"}, 
     * options={"description"="Mettre à jour un compte TVA", "permission"="ACCOUNTING:TVA:EDIT"})
     */
    public function edit(Request $request, $tva)
    {
        try {
            $data = \json_decode($request->getContent());
            $tva = $this->tvaAccountManager->update($tva, $data);
            $response = (new JsonHelper($tva, 'Le compte TVA a été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tva']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['tva']]);
    }

    /**
     * @Route("/{tva}/delete", name="delete_accounting_tva", methods={"DELETE"},
     * options={"description"="Supprimer un compte TVA", "permission"="ACCOUNTING:TVA:DELETE"})
     */
    public function delete($tva)
    {
        try {
            $tva = $this->tvaAccountManager->delete($tva);
            $response = (new JsonHelper(null, 'Le compte TVA a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tva', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tva', 'file', 'folder']]);
    }

    /**
     * @Route("/{tva}/state", name="change_state_accounting_tva", methods={"GET"},
     * options={"description"="Changer l'état d'un compte TVA", "permission"="ACCOUNTING:TVA:STATE"})
     */
    public function state($tva)
    {
        try {
            $tva = $this->tvaAccountManager->changeState($tva);
            $response = (new JsonHelper($tva, 'L\'état du compte TVA a été mis à jour avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tva', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tva', 'file', 'folder']]);
    }
}