<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ReportManager;
use App\Repository\Client\ReportRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/report")
 */
class ReportController extends AbstractController
{
    private $reportManager;
    private $reportRepository;
    public function __construct(
        ReportManager $reportManager,
        ReportRepository $reportRepository
    )
    {
        $this->reportManager = $reportManager;    
        $this->reportRepository = $reportRepository;
    }

    /**
     * @Route("/", name="index_report", methods={"GET"}, 
     * options={"description"="Liste des rapports travaux", "permission"="REPORT:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());  
        try { 
            $reports = $this->reportRepository->findBy(['agency' => $agency], ['id' => 'ASC']);           
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['report',"promotion"]]);
        }
        return $this->json($reports, 200, [], ['groups' => ['report',"promotion"]]);          
    }

    /**
     * @Route("/show", name="report_show", methods={"GET"},
     * options={"description"="Détails d'un rapport travaux", "permission"="REPORT:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $reports = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $reports = $this->reportRepository->findOneByUuid($data->uuid);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['report']]);
        }
        return $this->json($reports, 200, [], ['groups' => ['report']]);
    }

    /**
     * @Route("/new", name="new_report", methods={"POST"}, 
     * options={"description"="Créer un nouveau rapport travaux", "permission"="REPORT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->get('data'));
            $agency = AgencyHelper::agency($this->getUser()); 
            $reports = $this->reportManager->create($data,$agency);
            $response = (new JsonHelper($reports, 'Le rapport des travaux à créé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['report', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['report']]);
    }

     /**
     * @Route("/{report}/edit", name="edit_report", methods={"POST"}, 
     * options={"description"="Modifier un rapport travaux", "permission"="REPORT:EDIT"})
     */
    public function edit(Request $request)
    {
        try {
            $data = \json_decode($request->get('data'));          
            $agency = AgencyHelper::agency($this->getUser());             
            $reports = $this->reportManager->update($data, $agency);
            $response = (new JsonHelper($reports, 'Le rapport des travaux à modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['report', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['report']]);
    }


    /**
     * @Route("/{uuid}/delete", name="delete_report", methods={"DELETE"},
     * options={"description"="Supprimer un rapport travaux", "permission"="REPORT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $this->reportManager->delete($uuid);
            $response = (new JsonHelper(null, 'Le rapport des travaux a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['report']]);
        }
        return $this->json($response, 200, [], ['groups' => ['report']]);
    }

}