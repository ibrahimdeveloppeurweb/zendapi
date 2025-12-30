<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Services\BillingService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Utils\TypeVariable;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @Route(path="/billing")
 */
class BillingController extends AbstractController
{
    private $billingService;
    public function __construct(
        BillingService $billingService
    ) 
    {
        $this->billingService = $billingService;
    }

    /**
     * @Route("/balance", name="web_balance", methods={"GET"},
     * options={"description"="Balance"})
     */
    public function tenantTransactions()
    {
        try {
            $balance = $this->billingService->retrieveBalance();
            $response = (new JsonHelper($balance, 'Balance actuelle', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['transaction', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['transaction','folder', 'file']]);
    }
}