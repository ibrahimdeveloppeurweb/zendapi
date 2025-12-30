<?php

namespace App\Controller\Accounting;

use App\Exception\ExceptionApi;
use App\Helpers\JsonHelper;
use App\Manager\Accounting\OperationManager;
use App\Repository\Accounting\OperationRepository;
use App\Repository\Admin\AgencyRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/accounting/operation")
 */
class OperationController extends AbstractController {

    public $operationRepository;
    public $agencyRepository;
    public $operationManager;

    public function __construct(
        OperationRepository $operationRepository,
        AgencyRepository $agencyRepository,
        OperationManager $operationManager
    ) {
        $this->operationRepository = $operationRepository;
        $this->agencyRepository = $agencyRepository;
        $this->operationManager = $operationManager;
    }

    /**
     * @Route("/", name="index_operation", methods={"GET"}, 
     * options={"description"="Liste des opérations comptables", "permission"="ACCOUNTING:OPERATION:LIST"})
     */
    public function index(Request $request)
    {
        $operations = [];
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = null;
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if($agency){
                $operations = $this->operationRepository->findBy(['agency' => $agency], ['dateOp' => 'ASC'], 10);
                return $this->json($operations, 200, [], ['groups' => ['operation']]);
            }
            $operations = $this->operationRepository->findBy([], ['dateOp' => 'ASC'], 10);
            return $this->json($operations, 200, [], ['groups' => ['operation']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['operation']]);
        }
        return $this->json($operations, 200, [], ['groups' => ['operation']]);
    }

    /**
     * @Route("/{uuid}/show", name="show_operation", methods={"GET"},
     * options={"description"="Détails d'une operation comptable", "permission"="ACCOUNTING:OPERATION:SHOW"})
     */
    public function show($uuid)
    {
        $operation = null;
        try {
            $operation = $this->operationRepository->findOneByUuid($uuid);    
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['operation']]);
        }
        return $this->json($operation, 200, [], ['groups' => ['operation']]);
    }


    /**
     * @Route("/{operation}/edit", name="edit_operation", methods={"POST"}, 
     * options={"description"="Mettre à jour une opération", "permission"="ACCOUNTING:OPERATION:EDIT"})
     */
    public function edit(Request $request, $operation)
    {
        try {
            $data = \json_decode($request->getContent());
            $operation = $this->operationManager->update($operation, $data);
            $response = (new JsonHelper($operation, 'L\'opération a été mise à jour avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['operation']]);
        }
        
        return $this->json($response, 200, [], ['groups' => ['operation']]);
    }
}