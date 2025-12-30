<?php

namespace App\Services;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class IAMService
{
    private $httpClient;
    private $baseUrl;
    private $apiKey;

    public function __construct(HttpClientInterface $httpClient, string $baseUrl, string $apiKey)
    {
        $this->httpClient = $httpClient;
        $this->baseUrl = $baseUrl;
        $this->apiKey = $apiKey;
    }

    public function sendSms(string $to, string $message, string $sender = "ZenAPI"): array
    {
        $url = 'http://135.181.44.102:8083/api/communicationManagement/v1/communicationMessage';

        $this->baseUrl = $url;

        $response = $this->httpClient->request('POST', $this->baseUrl, [
            'headers' => [
                'x-app-token'   => $this->apiKey,
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'receiver'    => $to,
                'sender'      =>  $sender,
                'content'     => $message,
                'messageType' => 'SMS',
            ],
        ]);

        return $response->toArray();
    }
}