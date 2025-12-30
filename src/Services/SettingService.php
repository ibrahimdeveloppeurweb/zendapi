<?php

namespace App\Services;

class SettingService
{
    public function  __construct()
    {
    }

    public function qrcode($qrcode): ?string
    {
        $path = "uploads/qr-code/" . $qrcode;
        if ($qrcode && file_exists($path)) {
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            return 'data:image/' . $type . ';base64,' . base64_encode($data);
        }
        return null;
    }
}
