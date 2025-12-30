<?php

namespace App\Helpers;

use App\Entity\Admin\User;
use App\Entity\Admin\Agency;

class AgencyHelper
{
    public static function agency(User $user): ?Agency
    {
        /**  @var Agency */
        $agency = null;
        if ($user->getAgency()) {
            $agency = $user->getAgency();
        } elseif ($user->getTenant()) {
            $agency = $user->getTenant()->getAgency();
        } elseif ($user->getOwner()) {
            $agency = $user->getOwner()->getAgency();
        } elseif ($user->getCustomer()) {
            $agency = $user->getCustomer()->getAgency();
        }
        return $agency;
    }
}
