<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\FiscalYearManager;
use App\Repository\Accounting\FiscalYearRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/fiscal")
 */
class FiscalYearController extends AbstractController {

    public $fiscalYearRepository;
    public $agencyRepository;
    public $trusteeRepository;
    public $fiscalYearManager;

    public function __construct(
        FiscalYearRepository $fiscalYearRepository,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository,
        FiscalYearManager $fiscalYearManager
    ) {
        $this->fiscalYearRepository = $fiscalYearRepository;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->fiscalYearManager = $fiscalYearManager;
    }

    /**
     * @Route("/", name="index_accounting_fiscal_year", methods={"GET"}, 
     * options={"description"="Liste des exercices comptable", "permission"="ACCOUNTING:FISCAL:LIST"})
     */
    public function index(Request $request)
    {
        $fiscals = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $trustee = null;
            $agency = null;
            if (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) {
                $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
            }
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($trustee){
                $fiscals = $this->fiscalYearRepository->findBy(['trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($fiscals, 200, [], ['groups' => ['fiscal']]);
            }
            if($agency){
                $fiscals = $this->fiscalYearRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($fiscals, 200, [], ['groups' => ['fiscal']]);
            }
            if($trustee && $agency){
                $fiscals = $this->fiscalYearRepository->findBy(['trustee' => $trustee, 'agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($fiscals, 200, [], ['groups' => ['fiscal']]);
            }
            $fiscals = $this->fiscalYearRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($fiscals, 200, [], ['groups' => ['fiscal']]);
        }catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fiscal']]);
        }
        return $this->json($fiscals, 200, [], ['groups' => ['fiscal']]);
    }

     /**
     * @Route("/new", name="new_accounting_fiscal_year", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau exercice comptable", "permission"="ACCOUNTING:FISCAL:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $fiscal = $this->fiscalYearManager->create($request, $data);
            $response = (new JsonHelper($fiscal, 'L\'exercice comptable a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fiscal', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fiscal', 'file', 'folder']]);
    }


    /**
     * @Route("/{fiscal}/edit", name="edit_accounting_fiscal_year", methods={"POST"}, 
     * options={"description"="Mettre à jour un exercice comptable", "permission"="ACCOUNTING:FISCAL:EDIT"})
     */
    public function edit(Request $request, $fiscal)
    {
        try {
            $data = \json_decode($request->getContent());
            $fiscal = $this->fiscalYearManager->update($fiscal, $data);
            $response = (new JsonHelper($fiscal, 'L\'exercice comptable a été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fiscal']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['fiscal']]);
    }

    /**
     * @Route("/{fiscal}/delete", name="delete_accounting_fiscal_year", methods={"DELETE"},
     * options={"description"="Supprimer un exercice comptable", "permission"="ACCOUNTING:FISCAL:DELETE"})
     */
    public function delete($fiscal)
    {
        try {
            $fiscal = $this->fiscalYearManager->delete($fiscal);
            $response = (new JsonHelper(null, 'L\'exercice comptable a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fiscal', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fiscal', 'file', 'folder']]);
    }

    /**
     * @Route("/{fiscal}/state", name="change_state_accounting_fiscal_year", methods={"GET"},
     * options={"description"="Changer l'état d'un exercice comptable", "permission"="ACCOUNTING:FISCAL:STATE"})
     */
    public function state($fiscal)
    {
        try {
            $fiscal = $this->fiscalYearManager->changeState($fiscal);
            $response = (new JsonHelper($fiscal, 'L\'état de l\'exercice comptable a été mis à jour avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fiscal', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fiscal', 'file', 'folder']]);
    }

    /**
     * @Route("/active", name="accounting_active_fiscal_year", methods={"GET"}, 
     * options={"description"="Exercice comptable en cours", "permission"="ACCOUNTING:FISCAL:SHOW"})
     */
    public function active(Request $request)
    {
        $fiscal = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $trustee = null;
            $agency = null;
            if (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) {
                $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
            }
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($trustee){
                $fiscal = $this->fiscalYearRepository->findOneByTrustee($trustee);
                return $this->json($fiscal, 200, [], ['groups' => ['fiscal']]);
            }
            if($agency){
                $fiscal = $this->fiscalYearRepository->findOneByAgency($agency);
                return $this->json($fiscal, 200, [], ['groups' => ['fiscal']]);
            }
            if($trustee && $agency){
                $fiscal = $this->fiscalYearRepository->findOneBy(['trustee' => $trustee, 'agency' => $agency]);
                return $this->json($fiscal, 200, [], ['groups' => ['fiscal']]);
            }
        }catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fiscal']]);
        }
        return $this->json($fiscal, 200, [], ['groups' => ['fiscal']]);
    }
}