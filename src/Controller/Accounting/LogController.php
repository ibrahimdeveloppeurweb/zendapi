<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\LogManager;
use App\Repository\Accounting\LogNatureRepository;
use App\Repository\Accounting\LogRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/log")
 */
class LogController extends AbstractController {

    public $accountingLogRepository;
    public $accountingLogNatureRepository;
    public $accountingLogManager;
    public $agencyRepository;
    public $trusteeRepository;

    public function __construct(
        LogRepository $accountingLogRepository,
        LogNatureRepository $accountingLogNatureRepository,
        LogManager $accountingLogManager,
        AgencyRepository $agencyRepository,
        TrusteeRepository $trusteeRepository
    ) {
        $this->accountingLogRepository = $accountingLogRepository;
        $this->accountingLogNatureRepository = $accountingLogNatureRepository;
        $this->accountingLogManager = $accountingLogManager;
        $this->agencyRepository = $agencyRepository;
        $this->trusteeRepository = $trusteeRepository;
    }

    /**
     * @Route("/", name="index_accounting_log", methods={"GET"}, 
     * options={"description"="Liste des journaux comptables", "permission"="ACCOUNTING:LOG:LIST"})
     */
    public function index(Request $request)
    {
        $logs = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $nature = null;
            $agency = null;
            $trustee = null;
            if (isset($data->nature) && TypeVariable::is_not_null($data->nature)) {
                $nature = $this->accountingLogNatureRepository->findOneByUuid($data->nature);
            }
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) {
                $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
            }
            if($nature && $agency && $trustee){
                $logs = $this->accountingLogRepository->findBy(['nature' => $nature, 'agency' => $agency, 'trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($logs, 200, [], ['groups' => ['log']]);
            }
            if($nature && $trustee){
                $logs = $this->accountingLogRepository->findBy(['nature' => $nature, 'trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($logs, 200, [], ['groups' => ['log']]);
            }
            if($agency && $trustee){
                $logs = $this->accountingLogRepository->findBy(['agency' => $agency, 'trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($logs, 200, [], ['groups' => ['log']]);
            }
            if($nature){
                $logs = $this->accountingLogRepository->findBy(['nature' => $nature], ['id' => 'DESC'], 10);
                return $this->json($logs, 200, [], ['groups' => ['log']]);
            }
            if($agency){
                $logs = $this->accountingLogRepository->findBy(['agency' => $agency], ['id' => 'DESC'], 10);
                return $this->json($logs, 200, [], ['groups' => ['log']]);
            }
            if($trustee){
                $logs = $this->accountingLogRepository->findBy(['trustee' => $trustee], ['id' => 'DESC'], 10);
                return $this->json($logs, 200, [], ['groups' => ['log']]);
            }
            $logs = $this->accountingLogRepository->findBy([], ['id' => 'DESC'], 10);
            return $this->json($logs, 200, [], ['groups' => ['log']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['log']]);
        }
        return $this->json($logs, 200, [], ['groups' => ['log']]);
    }

    /**
     * @Route("/new", name="new_accounting_log", methods={"POST"}, 
     * options={"description"="Ajouter un journal comptable", "permission"="ACCOUNTING:LOG:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $log = $this->accountingLogManager->create($request, $data);
            $response = (new JsonHelper($log, 'Le journal comptable a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['log', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['log', 'file', 'folder']]);
    }


    /**
     * @Route("/{log}/edit", name="edit_accounting_log", methods={"POST"}, 
     * options={"description"="Mettre à jour un journal comptable", "permission"="ACCOUNTING:LOG:EDIT"})
     */
    public function edit(Request $request, $log)
    {
        try {
            $data = \json_decode($request->getContent());
            $log = $this->accountingLogManager->update($log, $data);
            $response = (new JsonHelper($log, 'Le journal comptable été mis à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['log']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['log']]);
    }

    /**
     * @Route("/{log}/delete", name="delete_accounting_log", methods={"DELETE"},
     * options={"description"="Supprimer un journal comptable", "permission"="ACCOUNTING:LOG:DELETE"})
     */
    public function delete($log)
    {
        try {
            $log = $this->accountingLogManager->delete($log);
            $response = (new JsonHelper(null, 'Le journal comptable a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['log', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['log', 'file', 'folder']]);
    }

    /**
     * @Route("/{log}/state", name="change_state_accounting_log", methods={"GET"},
     * options={"description"="Changer l'état d'un journal comptable", "permission"="ACCOUNTING:LOG:STATE"})
     */
    public function state($log)
    {
        try {
            $log = $this->accountingLogManager->changeState($log);
            $response = (new JsonHelper($log, 'L\'état du journal comptable a été mis à jour avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['log', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['log', 'file', 'folder']]);
    }
}