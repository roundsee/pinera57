<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteConfigController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(SiteConfig::get());
    }

    public function update(Request $request): JsonResponse
    {
        if (strlen((string) $request->getContent()) > 2 * 1024 * 1024) {
            return response()->json([
                'message' => 'Konfigurasi terlalu besar (maks 2MB).',
            ], 413);
        }

        $config = $request->json()->all();

        if (! is_array($config)) {
            return response()->json([
                'message' => 'Format konfigurasi tidak valid.',
            ], 422);
        }

        SiteConfig::put($config);

        return response()->json([
            'message' => 'Konfigurasi halaman utama berhasil disimpan.',
            'data' => $config,
        ]);
    }
}
