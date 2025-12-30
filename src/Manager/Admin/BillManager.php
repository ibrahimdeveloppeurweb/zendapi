<?php

namespace App\Manager\Admin;

use App\Entity\Admin\Bill;

class BillManager
{
    public function __construct()
    {
    }

    public function create($data) {
    }

    public function update(Bill $facture, $data) {
        $facture->hydrate([$data]);
    }
}