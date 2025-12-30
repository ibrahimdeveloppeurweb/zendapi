<?php

namespace App\Controller\Billing;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Billing\PaystackManager;
use App\Utils\TypeVariable;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/api/private/paystack")
 */
class PaystackController extends AbstractController
{
    private $paystackManager;
    public function __construct(
        PaystackManager $paystackManager
    ) {
        $this->paystackManager = $paystackManager;
    }

    /**
     * @Route("/countries", name="paystack_countries", methods={"GET"}, 
     * options={"description"="Liste des pays supportés par Paystack"})
     */
    public function countries(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $countries = $this->paystackManager->getCountries();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        } 
        return $this->json($countries, 200, [], ['groups' => []]);       
    }

    /**
     * @Route("/banks", name="paystack_banks", methods={"GET"}, 
     * options={"description"="Liste des banques supportés par Paystack"})
     */
    public function banks(Request $request)
    {
        try {
            $data = \json_decode(json_encode($request->query->all()));
            $country = null;
            if (isset($data->country) && TypeVariable::is_not_null($data->country)) {
                $country = $data->country;
            }
            $agency = AgencyHelper::agency($this->getUser());
            $banks = $this->paystackManager->getBanks($country);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        } 
        return $this->json($banks, 200, [], ['groups' => []]);       
    }

    /**
     * @Route("/create/sub-account", name="paystack_create_sub_account", methods={"POST"},
     * options={"description"="Créer un sous compte Paystack"})
     */
    public function createSubAccount(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $subAccount = $this->paystackManager->createSubAccount($data, $agency);
            $response = (new JsonHelper($subAccount, 'Sous compte créé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        }
        return $this->json($response, 200, [], ['groups' => []]);
    }

    /**
     * @Route("/sub-account/show", name="paystack_show_sub_account", methods={"GET"}, 
     * options={"description"="Détails d'un sous compte Paystack"})
     */
    public function showSubAccount(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $agency = AgencyHelper::agency($this->getUser());
            $subAccount = $this->paystackManager->fetchSubAccount($data->id);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        } 
        return $this->json($subAccount, 200, [], ['groups' => []]);       
    }

    /**
     * @Route("/initialize/split-payment", name="paystack_initialize_split_payment", methods={"POST"},
     * options={"description"="Créer un sous compte Paystack"})
     */
    public function initializeSplitPayment(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paystackManager->initializeSplitPayment($data, $agency);
            $response = (new JsonHelper($payment, 'Paiement initialisé créé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        }
        return $this->json($response, 200, [], ['groups' => []]);
    }

    /**
     * @Route("/resolve/card", name="paystack_resolve_card", methods={"POST"},
     * options={"description"="Retourne les informations d'une carte à partir des 6 premiers chiffres"})
     */
    public function resolveCard(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $payment = $this->paystackManager->resolveCardBin($data, $agency);
            $response = (new JsonHelper($payment, 'Informations retournées avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        }
        return $this->json($response, 200, [], ['groups' => []]);
    }
}