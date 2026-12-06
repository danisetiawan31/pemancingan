<?php
// File: app/Http/Controllers/Api/Owner/OperationalConfigController.php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\OperationalConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationalConfigController extends Controller
{
    /**
     * GET /api/owner/operational-config
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => ['closing_time' => OperationalConfig::current()->closing_time],
        ]);
    }

    /**
     * PUT /api/owner/operational-config
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'closing_time' => 'required|string|date_format:H:i',
        ]);

        $config = OperationalConfig::current();
        $config->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Jam tutup berhasil diperbarui',
            'data'    => ['closing_time' => $config->closing_time],
        ]);
    }
}
