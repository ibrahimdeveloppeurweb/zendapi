<?php

namespace App\Sms;

use App\Services\SmsService;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingSmsRepository;

class AdminSms
{
    private $em;
    private $smsService;
    private $settingSmsRepository;
    private $messageError = "Les notifications n'ont pas été envoyés";
    public function __construct(
        SmsService $smsService,
        EntityManagerInterface $em,
        SettingSmsRepository $settingSmsRepository
    ) {
        $this->em = $em;
        $this->smsService = $smsService;
        $this->settingSmsRepository = $settingSmsRepository;
    }
}
