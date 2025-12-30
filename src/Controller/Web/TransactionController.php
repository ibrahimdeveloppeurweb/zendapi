<?php

namespace App\Controller\Web;

use App\Billing\CustomerBilling;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Billing\TenantBilling;
use App\Billing\PreservationBilling;
use App\Exception\ExceptionApi;
use App\Services\BillingService;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Console\Input\ArrayInput;
use App\Repository\Billing\TransactionRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/transaction")
 */
class TransactionController extends AbstractController
{
    private $tenantBilling;
    private $preservationBilling;
    private $billingService;
    private $transactionRepository;
    private $tenantRepository;
    private $agencyRepository;
    private $customerBilling;
    private $customerRepository;
    public function __construct(
        TenantBilling $tenantBilling,
        PreservationBilling $preservationBilling,
        BillingService $billingService,
        TransactionRepository $transactionRepository,
        TenantRepository $tenantRepository,
        AgencyRepository $agencyRepository,
        CustomerBilling $customerBilling,
        CustomerRepository $customerRepository
    ) 
    {
        $this->tenantBilling = $tenantBilling;
        $this->preservationBilling = $preservationBilling;        
        $this->billingService = $billingService;
        $this->transactionRepository = $transactionRepository;
        $this->tenantRepository = $tenantRepository;
        $this->agencyRepository = $agencyRepository;
        $this->customerBilling = $customerBilling;
        $this->customerRepository = $customerRepository;
    }

    /**
     * @Route("/tenant", name="web_transactions_tenant", methods={"GET"},
     * options={"description"="Liste des transactions d'un locataire"})
     */
    public function tenant(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $transactions = null;
        $tenant = null;
        try {
            if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant) && $data->tenant) {
                $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
            }      
            if ($tenant) {
                $transactions = $this->transactionRepository->findTransactionsBy($tenant, null, null, null);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }
            if ($tenant && isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status) {
                $transactions = $this->transactionRepository->findTransactionsBy($tenant, null, null, $data->status);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }
            if (isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, null, $data->status);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }

            $transactions = $this->transactionRepository->findBy([], ['createdAt' => 'DESC'], 10);
            $response = (new JsonHelper($transactions, 'Transactions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/client", name="web_transactions_client", methods={"GET"},
     * options={"description"="Liste des transactions d'un client"})
     */
    public function client(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $transactions = null;
        $client = null;
        try {
            if (isset($data->client) && TypeVariable::is_not_null($data->client) && $data->client) {
                $client = $this->customerRepository->findOneByUuid($data->client);
            }      
            if ($client) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, $client, null, null);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }
            if ($client && isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, $client, null, $data->status);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }
            if (isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, null, $data->status);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }

            $transactions = $this->transactionRepository->findBy([], ['createdAt' => 'DESC'], 10);
            $response = (new JsonHelper($transactions, 'Transactions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/agency", name="web_transactions_agency", methods={"GET"},
     * options={"description"="Liste des transactions d'une agence"})
     */
    public function agency(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $transactions = null;
        $agency = null;
        try {
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            if ($agency) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, $agency, null);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }
            if ($agency && isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, $agency, $data->status);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }
            if (isset($data->status) && TypeVariable::is_not_null($data->status) && $data->status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, null, $data->status);
                return $this->json($transactions, 200, [], ['groups' => ['transaction']]);
            }

            $transactions = $this->transactionRepository->findBy([], ['createdAt' => 'DESC'], 10);
            $response = (new JsonHelper($transactions, 'Transactions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/show", name="show_web_transaction", methods={"GET"},
     * options={"description"="Details d'une transaction"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $transaction = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $transaction = $this->transactionRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->reference) && TypeVariable::is_not_null($data->reference)) {
                $transaction = $this->transactionRepository->findOneByReference($data->reference);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($transaction, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/status", name="web_transaction_status", methods={"POST"},
     * options={"description"="Recuperer le statut d'une transaction"})
     */
    public function status(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $transaction = $this->billingService->retrieveCheckout($data);
            $response = (new JsonHelper($transaction, 'Transaction trouvée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/tenant/invoice", name="web_transaction_tenant_invoice", methods={"POST"},
     * options={"description"="Ajouter une transaction concernant un locataire"})
     */
    public function tenantTransaction(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $transaction = $this->tenantBilling->transaction($data);
            $response = (new JsonHelper($transaction, 'Transaction effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/client/invoice/folder", name="web_transaction_client_invoice_folder", methods={"POST"},
     * options={"description"="Ajouter une transaction concernant un client"})
     */
    public function clientTransaction(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $transaction = $this->customerBilling->transaction($data);
            $response = (new JsonHelper($transaction, 'Transaction effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/tenant", name="web_transactions_tenant", methods={"GET"},
     * options={"description"="Tenant transactions"})
     */
    public function tenantTransactions(Request $request)
    {
        $transactions = null;
        $tenant = null;
        $status = null;
        try {
            $data = \json_decode(json_encode($request->query->all()));
        
            if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
                $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
            }
            
            if (isset($data->status) && TypeVariable::is_not_null($data->status)) {
                $status = $data->status;
            }

            $transactions = $this->transactionRepository->findAll();
            
            if ($tenant) {
                $transactions = $this->transactionRepository->findTransactionsBy($tenant, null, null, null);
            }
            
            if ($status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, null, $status);
            }
            
            if ($tenant && $status) {
                $transactions = $this->transactionRepository->findTransactionsBy($tenant, null, null, $status);
            }

            $response = (new JsonHelper($transactions, 'Transactions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/agency", name="web_transactions_agency", methods={"GET"},
     * options={"description"="Agency transactions"})
     */
    public function agencyTransactions(Request $request)
    {
        $transactions = null;
        $agency = null;
        $status = null;
        try {
            $data = \json_decode(json_encode($request->query->all()));
        
            if (isset($data->agency) && TypeVariable::is_not_null($data->agency)) {
                $agency = $this->agencyRepository->findOneByUuid($data->agency);
            }
            
            if (isset($data->status) && TypeVariable::is_not_null($data->status)) {
                $status = $data->status;
            }

            $transactions = $this->transactionRepository->findAll();
            
            if ($agency) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, $agency, null);
            }
            
            if ($status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, null, $status);
            }
            
            if ($agency && $status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, $agency, $status);
            }

            $response = (new JsonHelper($transactions, 'Transactions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

    /**
     * @Route("/client", name="web_transactions_client", methods={"GET"},
     * options={"description"="Client transactions"})
     */
    public function clientTransactions(Request $request)
    {
        $transactions = null;
        $client = null;
        $status = null;
        try {
            $data = \json_decode(json_encode($request->query->all()));
        
            if (isset($data->client) && TypeVariable::is_not_null($data->client)) {
                $client = $this->customerRepository->findOneByUuid($data->client);
            }
            
            if (isset($data->status) && TypeVariable::is_not_null($data->status)) {
                $status = $data->status;
            }

            $transactions = $this->transactionRepository->findAll();
            
            if ($client) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, $client, null, null);
            }
            
            if ($status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, null, null, $status);
            }
            
            if ($client && $status) {
                $transactions = $this->transactionRepository->findTransactionsBy(null, $client, null, $status);
            }

            $response = (new JsonHelper($transactions, 'Transactions trouvées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }


     /**
     * @Route("/preservation/invoice", name="web_transaction_preservation_invoice", methods={"POST"},
     * options={"description"="Ajouter une transaction concernant une preservation"})
     */
    public function preservationTransaction(Request $request)
    {
        try {
            $data = json_decode($request->get('data'));
            $transaction = $this->preservationBilling->transaction($data);
            $response = (new JsonHelper($transaction, 'Transaction effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

     /**
     * @Route("/retried-preservation", name="retried_preservation", methods={"POST"}, 
     * options={"description"="Récupérer un paiement depuis billing", "permission"="RETRIED:PAYEMENT"})
     */
    public function retrieveCheckout(Request $request)
    {
        try {
            $data = json_decode($request->get('data'));
            $paiement = $this->preservationBilling->retrieveCheckout($data, null);
            $response = (new JsonHelper($paiement, null, 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => 'transaction']);
    }


    /**
     * @Route("/normalize", name="web_transactions_normalize", methods={"GET"},
     * options={"description"="Lancement de la cron manuellement"})
     */
    public function normalize(KernelInterface $kernel)
    {
        try {
            $application = new Application($kernel);
            $application->setAutoExit(false);

            $input = new ArrayInput([
                'command' => 'z:g:t:s'
            ]);

            // You can use NullOutput() if you don't need the output
            $output = new BufferedOutput();
            $application->run($input, $output);

            // return the output, don't use if you used NullOutput()
            $content = $output->fetch();
            $response = (new JsonHelper($content, 'Transactions normalisées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction']]);
    }

     /**
     * @Route("/{type}", name="web_transactions_normalize", methods={"GET"},
     * options={"description"="Lancement de la cron manuellement"})
     */
    public function reference(Request $request)
    {

        $data = \json_decode(json_encode($request->query->all()));
        $transaction = null;
        try {
            if (isset($data->reference) && TypeVariable::is_not_null($data->reference)) {
                $transaction = $this->transactionRepository->findOneByReference($data->reference);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction']]);
        }
        return $this->json($transaction, 200, [], ['groups' => ['transaction']]);
    }

}