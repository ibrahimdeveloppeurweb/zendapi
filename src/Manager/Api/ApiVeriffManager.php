<?php

namespace App\Manager\Api;

use GuzzleHttp\Client;
use App\Exception\ExceptionApi;
use Symfony\Component\HttpFoundation\Response;

class ApiVeriffManager
{
  private $keyEmail = '6bb64d67d5a64b0d90ba8b0fd2c410af';
  private $keyPhone = 'fa57c3e63d0941edbf8745e2119e7142';
  public function __construct(){}

  // Verification de mail
  public function apiMailer($email){
    $client = new Client();
    $url = 'https://emailvalidation.abstractapi.com/v1/?api_key='.$this->keyEmail.'&email='.$email;
    $response = $client->request('GET', $url, []);
    $data = json_decode($response->getBody()->getContents());   
    if ($data->deliverability === "UNDELIVERABLE") {
      throw new ExceptionApi('L\'adresse mail '.$email.' que vous avez renseigné n\'existe pas.',
        ['msg' => 'L\'adresse mail '.$email.' que vous avez renseigné n\'existe pas.'], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
    return $data;
  }

  // Verification de numero de telephone
  public function apiPhone($contact){ 
    $client = new Client();
    $url = 'https://phonevalidation.abstractapi.com/v1/?api_key='.$this->keyPhone.'&phone='.$contact;
    $response = $client->request('GET', $url, []);
    $data = json_decode($response->getBody()->getContents());  
    if ($data->valid === false) {
      throw new ExceptionApi('Le numéro téléphone que vous avez renseigné n\'est pas valide.',
        ['msg' => 'Le numéro téléphone que vous avez renseigné n\'est pas valide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
    return $data;
  }
}