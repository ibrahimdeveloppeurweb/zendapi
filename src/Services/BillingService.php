<?php

namespace App\Services;

use App\Exception\ExceptionApi;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;

class BillingService 
{
    const OPERATOR = [
        'MTN' => 'MTN',
        'MOOV' => 'MOOV',
        'WAVE' => 'WAVE',
        'ORANGE' => 'ORANGE',
        'DEBITCARD' => 'DEBITCARD'
    ];
    private $billing_base_url;
    public $httpClientInterface;
    public function __construct(HttpClientInterface $httpClientInterface) {
        $this->billing_base_url = (isset($_ENV['BILLING_URL']) ? $_ENV['BILLING_URL'] : "https://billing.zenapi.immo");
        $this->httpClientInterface = $httpClientInterface;
    }

    /**
     * Création du checkout (Création de la transaction depuis le billing)
     * @param object $data
     * @return array
     */
    public function checkout(object $data) {
        $url = $this->billing_base_url . '/' . strtolower(BillingService::OPERATOR[$data->operator]) . '/transactions';
        //Request
        $request = [
            "amount" => $data->amount,
            "clientReference" => $data->reference,
            "mobile" => isset($data->mobile) ? str_replace(' ', '', $data->mobile) : null,
            "otp" =>  isset($data->otp) ? str_replace(' ', '', $data->otp) : null,
            'channel' => $data->operator === "WAVE" ? "web" : $data->channel,
            'platform' => $data->platform,
            'successUrl' => isset($data->successUrl) ? $data->successUrl : "https://billing.zenapi.immo",
            'errorUrl' => isset($data->errorUrl) ? $data->errorUrl : "https://billing.zenapi.immo",
            'callbackUrl' => isset($data->errorUrl) ? $data->errorUrl : null,
            'countryCode' => isset($data->countryCode) ? $data->countryCode : "CI"
        ];

        try {
            $response = $this->httpClientInterface->request('POST', $url, [
                'headers' => ['Accept' => 'application/json'],
                'body' => stripslashes(json_encode($request))
            ]);
            return $response->toArray();
        } catch (ExceptionApi $e) {
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }
    
    /**
     * Recuperation du checkout (Recuperation de la transaction depuis le billing)
     * @param object $data
     * @return array
     */
    public function retrieveCheckout(object $data) {
        $url = $this->billing_base_url . '/' . strtolower(BillingService::OPERATOR[$data->operator]) . '/transactions/'. $data->transactionId;
        try {
            $response = $this->httpClientInterface->request('GET', $url);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Création du payout (Création de la retribution depuis le billing)
     */
    public function payout($data) {
        $url = $this->billing_base_url . '/' . strtolower(BillingService::OPERATOR['WAVE']) . '/payout';
        try {
            $response = $this->httpClientInterface->request('POST', $url, [
                'headers' => [
                    'Accept' => 'application/json'
                ],
                'body' => stripslashes(json_encode($data))
            ]);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Retrieve a payout
     */
    public function retrievePayout($data) {
        $url = $this->billing_base_url . '/' . strtolower(BillingService::OPERATOR['WAVE']) . '/payout/'. $data->transactionId;
        try {
            $response = $this->httpClientInterface->request('GET', $url);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Retrieve all transactions
     */
    public function retrieveTransactions($data) {
        $url = $this->billing_base_url . '/transactions';
        try {
            $response = $this->httpClientInterface->request('GET', $url);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Retrieve balance
     */
    public function retrieveBalance() {
        $url = $this->billing_base_url . '/wave/getbalance';
        try {
            $response = $this->httpClientInterface->request('GET', $url);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }
}