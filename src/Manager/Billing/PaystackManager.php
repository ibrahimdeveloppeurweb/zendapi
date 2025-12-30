<?php

namespace App\Manager\Billing;

use App\Entity\Admin\Agency;
use App\Entity\Admin\PaystackAccount;
use App\Services\PaystackService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class PaystackManager {

    private $paystackService;
    private $em;
    
    public function __construct(
        PaystackService $paystackService,
        EntityManagerInterface $em
    ) {
        $this->paystackService = $paystackService;
        $this->em = $em;
    }

    /**
     * @throws TransportExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function getCountries(): array
    {
        return $this->paystackService->getCountries();
    }

    /**
     * @throws TransportExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function getBanks($country): array
    {
        return $this->paystackService->getBanks($country);
    }

    /**
     * @throws TransportExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function createSubAccount($data, Agency $agency): ?PaystackAccount
    {
        $account = null;

        $response = $this->paystackService->createSubAccount($data);
        if ($response && $response['status']) {
            $account = new PaystackAccount();

            $account->setAccountNumber($response['data']['account_number'])
                ->setPaystackId($response['data']['id'])
                ->setPayStackCode($response['data']['subaccount_code'])
                ->setBusinessName(isset($response['data']['business_name']) ? $response['data']['business_name'] : null)
                ->setDescription(isset($response['data']['description']) ? $response['data']['description'] : null)
                ->setActive($response['data']['active'])
                ->setBankCode($response['data']['bank'])
                ->setSettlementBank($response['data']['settlement_bank'])
                ->setIsVerified($response['data']['is_verified'])
                ->setCurrency($response['data']['currency'])
                ->setAgency($agency)
            ;

            if (isset($data->charged)) {
                $account->setCharged($data->charged);
            }

            $this->em->persist($account);
            $this->em->flush();
        }
        return $account;
    }

    /**
     * @throws TransportExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function fetchSubAccount($id): array
    {
        return $this->paystackService->fetchSubAccount($id);
    }

    /**
     * @throws DecodingExceptionInterface
     * @throws TransportExceptionInterface
     */
    public function initializeSplitPayment($data, Agency $agency) {
        $account = $agency->getPaystackAccount();

        if (!$account) {
            // 
        }

        $data->subaccount = $account->getPaystackCode();
        $data->email = $agency->getEmail();

        $response = $this->paystackService->initializeSplitPayment($data);

        if ($response && $response['status']) {
            $this->em->persist($account);
            $this->em->flush();
        }
        return $account;
    }

    /**
     * @throws DecodingExceptionInterface
     * @throws TransportExceptionInterface
     */
    public function resolveCardBin($data, Agency $agency): array
    {

        $response = $this->paystackService->resolveCardBin($data);

        if ($response && $response['status']) {
            //
        }
        return $response;
    }
}