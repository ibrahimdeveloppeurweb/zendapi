<?php

namespace App\Services;

use App\Exception\ExceptionApi;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PaystackService {

    private $httpClientInterface;

    private $base_url;

    private $sk;

    private $logger;

    public function __construct(
        HttpClientInterface $httpClientInterface,
        LoggerInterface $logger
    ) {
        $this->httpClientInterface = $httpClientInterface;
        $this->logger = $logger;
        $this->base_url = 'https://api.paystack.co/';
        // $this->sk = 'sk_live_fb920c47cc83f7bd1a17bdd896a643397731fe1d';
        $this->sk = 'sk_test_c76bd545b52b1bba00a562f248b2f84f2c01586f';
    }

    /**
     * Retourne la liste des pays supportés par Paystack
     * @return array
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function getCountries() {
        try {
            $response = $this->httpClientInterface->request('GET', $this->base_url . 'country');
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Retourne la liste des banques et mobile money supportés par Paystack
     * @param $country
     * @return array
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function getBanks($country) {
        try {
            $response = $this->httpClientInterface->request('GET', $this->base_url . 'bank?country=' . ($country ?: ''));
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Créé un sous compte chez Paystack
     * @param $data
     * @return array
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function createSubAccount($data) {
        $body = [
            'business_name' => $data->businessName,
            'settlement_bank' => $data->bank,
            'account_number' => $data->accountNumber,
            'percentage_charge' => $data->percentage ?: 0,
        ];

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Authorization' => 'Bearer ' . $this->sk
        ];

        try {
            $response = $this->httpClientInterface->request('POST', $this->base_url . 'subaccount', [
                'headers' => $headers,
                'body' => http_build_query($body)
            ]);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Retourne les détails d'un sous compte chez Paystack
     * @param $id
     * @return array
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function fetchSubAccount($id) {
        try {
            $response = $this->httpClientInterface->request('GET', $this->base_url . 'subaccount/' . $id);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Initialise un paiement distribué par Paystack
     * @param $data
     * @return array
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function initializeSplitPayment($data) {
        $body = [
            'email' => $data->email,
            'amount' => (string) $data->amount,
            'subaccount' => $data->subaccount
        ];

        $headers = [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Authorization' => 'Bearer ' . $this->sk
        ];

        try {
            $response = $this->httpClientInterface->request('POST', $this->base_url . 'transaction/initialize', [
                'headers' => $headers,
                'body' => http_build_query($body)
            ]);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }

    /**
     * Retourne les informations d'une carte à partir des 6 premiers chiffres
     * @param $data
     * @return array
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function resolveCardBin($data) {

        $headers = [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Authorization' => 'Bearer ' . $this->sk
        ];

        try {
            $response = $this->httpClientInterface->request('GET', $this->base_url . 'decision/bin/' . $data->digits, [
                'headers' => $headers
            ]);
            return $response->toArray();
        } catch (HttpExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new ExceptionApi('Une erreur est survénue.',
                ['msg' => 'Une erreur est survénue.'], Response::HTTP_BAD_REQUEST
            );
        }
    }
}