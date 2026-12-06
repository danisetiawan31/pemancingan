<?php
// File: app/Http/Controllers/Api/Employee/OperationalConfigController.php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\OperationalConfig;
use Illuminate\Http\JsonResponse;

class OperationalConfigController extends Controller
{
    /**
     * GET /api/employee/operational-config
     * Status tutup dihitung dari jam server, bukan jam perangkat pegawai.
     */
    public function show(): JsonResponse
    {
        $config = OperationalConfig::current();

        return response()->json([
            'success' => true,
            'data'    => [
                'closing_time' => $config->closing_time,
                'is_closed'    => $config->isClosed(),
            ],
        ]);
    }
}
