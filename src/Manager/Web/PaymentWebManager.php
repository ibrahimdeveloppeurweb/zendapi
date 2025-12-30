<?php

namespace App\Manager\Web;

use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\InvoiceRepository;

class PaymentWebManager
{
    private $em;
    private $invoiceRepository;
    public function __construct(
        EntityManagerInterface $em,
        InvoiceRepository $invoiceRepository
    ){
        $this->em = $em;
        $this->invoiceRepository = $invoiceRepository;
    }

    public function create($data){
        $this->checkRequirements($data);
        return $data;
    }

    public function checkRequirements($data) {
    }
}