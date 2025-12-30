<?php

namespace App\Controller\Billing;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Manager\Billing\AgencyManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="/billing/agency")
 */
class AgencyController extends AbstractController
{

    private $agencyManager;
    public function __construct(
        AgencyManager $agencyManager
    ) {
        $this->agencyManager = $agencyManager;
    }

    /**
     * @Route("/checkout/success/{transactionId}", name="billing_agency_checkout_success", methods={"GET"}, 
     * options={"description"="URL de retour en cas de succès d'un checkout"}, defaults={"transactionId"=""})
     */
    public function success(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $transaction = $this->agencyManager->payment($data);
            $response = (new JsonHelper($transaction, '','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['tenant', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['tenant', 'file', 'folder']]);
    }

    /**
     * @Route("/checkout/failed/{transactionId}", name="billing_agency_checkout_failed", methods={"GET"}, 
     * options={"description"="URL de retour en cas d'échec d'un checkout"}, defaults={"transactionId"=""})
     */
    public function failed(Request $request)
    {
        dd('Transaction échouée');
    }
}