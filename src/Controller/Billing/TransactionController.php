<?php

namespace App\Controller\Billing;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Admin\DisbursManager;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Billing\TransactionRepository;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/api/private/agency/transaction")
 */
class TransactionController extends AbstractController
{
    private $disbursManager;
    private $agencyRepository;
    private $transactionRepository;
    public function __construct(
        DisbursManager $disbursManager,
        AgencyRepository $agencyRepository,
        TransactionRepository $transactionRepository
    ) {
        $this->disbursManager = $disbursManager;
        $this->agencyRepository = $agencyRepository;
        $this->transactionRepository = $transactionRepository;
    }

    /**
     * @Route("/", name="transaction_index", methods={"GET"}, 
     * options={"description"="Liste des transactions", "permission"="TRANSACTION:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $agency = AgencyHelper::agency($this->getUser());
            if (
                isset($data->dateD) && TypeVariable::is_not_null($data->dateD) && 
                isset($data->dateF) && TypeVariable::is_not_null($data->dateF)
            ) 
            {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
                $transactions = $this->transactionRepository->findFilterTransaction($agency, $data->dateD, $data->dateF);
                $transactions = $this->disbursManager->filtre($transactions, $agency);
                return $this->json($transactions, 200, []);
            }
            $transactions = $this->transactionRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        } 
        return $this->json($transactions, 200, [], ['groups' => ['transaction']]);       
    }
}