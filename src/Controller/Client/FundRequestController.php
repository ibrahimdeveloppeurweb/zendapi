<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Entity\Client\FundRequest;
use App\Manager\Client\FundRequestManager;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FundRequestRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/fund/request")
 */
class FundRequestController extends AbstractController
{
    private $fundRequestManager;
    private $fundRequestRepository;
    private $treasuryRepository;

    public function __construct(
        FundRequestManager $fundRequestManager,
        FundRequestRepository $fundRequestRepository,
        TreasuryRepository $treasuryRepository
    ) {
        $this->fundRequestManager = $fundRequestManager;
        $this->fundRequestRepository = $fundRequestRepository;  
        $this->treasuryRepository = $treasuryRepository;
    }

    /**
     * @Route("/", name="index_fund_request", methods={"GET"}, 
     * options={"description"="Liste des demandes de fonds", "permission"="FUND:REQUEST:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $treasury = null;
        $funds = [];
        if (isset($data->treasury) && TypeVariable::is_not_null($data->treasury)) 
            $treasury = $this->treasuryRepository->findOneByUuid($data->treasury);
        
        if ($treasury && isset($data->status) && TypeVariable::is_not_null($data->status)) 
            $funds = $this->fundRequestRepository->findBy(['agency' => $agency,'treasury' => $treasury,'status' => FundRequest::STATUS[$data->status],], ['createdAt' => 'DESC'], 20);
            return $this->json($funds, 200, [], ['groups' => ['fund']]);
        
        if ($treasury) {
            $funds = $this->fundRequestRepository->findBy(['agency' => $agency, 'treasury' => $treasury], ['createdAt' => 'DESC'], 20);
            return $this->json($funds, 200, [], ['groups' => ['fund']]);
        } 
        $funds = $this->fundRequestRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        return $this->json($funds, 200, [], ['groups' => ['fund']]);
    }

    /**
     * @Route("/new", name="new_fund_request", methods={"POST"}, 
     * options={"description"="Ajouter une nouvelle demande de fond", "permission"="FUND:REQUEST:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $fund = $this->fundRequestManager->create($data, $agency);
            $response = (new JsonHelper($fund, 'Ajout de demande enregistré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fund', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fund', 'default']]);
    }

    /**
     * @Route("/{fundRequest}/edit", name="edit_fund_request", methods={"POST"}, 
     * options={"description"="Modifier une demande de fond", "permission"="FUND:REQUEST:EDIT"})
     */
    public function edit(Request $request, $fundRequest)
    {
        try {
            $data = \json_decode($request->getContent());
            $fundRequest = $this->fundRequestManager->update($fundRequest, $data);
            $response = (new JsonHelper($fundRequest, 'La Demande de fond ' . $fundRequest->getCode() . ' a été modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['agency']]);
    }

    /**
     * @Route("/{uuid}/send", name="send_fund_request", methods={"POST"}, 
     * options={"description"="Transmission d'une demande de fond", "permission"="FUND:REQUEST:SEND"})
     */
    public function send($uuid)
    {
        try {
            $fund = $this->fundRequestManager->send($uuid);
            $response = (new JsonHelper($fund, 'Demande transmis avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['fund', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fund', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fund', 'folder']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_fund_request", methods={"POST"},
     * options={"description"="Valider une demande de fond", "permission"="FUND:REQUEST:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $fund = $this->fundRequestManager->validate($uuid);
            $response = (new JsonHelper($fund, 'Demande valider effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fund','default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fund']]);
    }

    /**
     * @Route("/disburse", name="disburse_fund_request", methods={"POST"},
     * options={"description"="Décaisse une demande de fond", "permission"="FUND:REQUEST:DISBURSE"})
     */
    public function disburse(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $fund = $this->fundRequestManager->disburse($content, AgencyHelper::agency($this->getUser()));
            $response = (new JsonHelper($fund, 'Decaissement effectué avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fund', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fund']]);
    }

    /**
     * @Route("/{uuid}/reject", name="reject_fund_request", methods={"POST"}, 
     * options={"description"="Rejeter une demande de fond", "permission"="FUND:REQUEST:REJECT"})
     */
    public function reject($uuid)
    {
        try {
            $fund = $this->fundRequestManager->reject($uuid);
            $response = (new JsonHelper($fund, 'Demande rejeté avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['fund', 'folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fund', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fund', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_fund_request", methods={"DELETE"},
     * options={"description"="Supprimer une demande de fond", "permission"="FUND:REQUEST:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $fund = $this->fundRequestManager->delete($uuid);
            $response = (new JsonHelper(null, 'La demande a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['fund', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['fund', 'folder']]);
    }
}