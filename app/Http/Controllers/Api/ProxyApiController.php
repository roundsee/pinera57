<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ProxyApiController extends Controller
{
    /**
     * Meneruskan request dari lokal ke API pihak ketiga via Prod
     */
    public function forward(Request $request)
    {
        // 1. Ambil dan validasi token rahasia dari header
        $clientToken = $request->header('X-Proxy-Token');
        $secretToken = env('PROXY_SECRET_TOKEN');

        if (!$clientToken || $clientToken !== $secretToken) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized: Token tidak valid atau tidak disertakan.'
            ], 401);
        }

        // 2. Validasi input wajib dari request body
        $validated = $request->validate([
            'target_url' => 'required|url',
            'method' => 'nullable|string|in:GET,POST,PUT,PATCH,DELETE',
            'headers' => 'nullable|array',
            'payload' => 'nullable',
            'raw_body' => 'nullable|string',
        ]);

        // 3. Pisahkan target_url dengan data payload asli
        $targetUrl = (string) $validated['target_url'];
        $method = strtoupper((string) ($validated['method'] ?? 'POST'));
        $payload = $request->input('payload', []);
        $rawBody = $request->input('raw_body');

        $forwardHeaders = $this->normalizeHeaders($request->input('headers', []));

        try {
            // 4. Tembak ke API asli yang mem-whitelist IP Prod
            $options = [];
            if ($method === 'GET') {
                $options['query'] = is_array($payload) ? $payload : [];
            } elseif (is_string($rawBody) && $rawBody !== '') {
                $options['body'] = $rawBody;
            } else {
                $options['json'] = $payload;
            }

            $response = Http::timeout(90)
                ->withHeaders($forwardHeaders)
                ->send($method, $targetUrl, $options);

            // 5. Kembalikan response apa adanya ke laptop lokal Anda
            return response($response->body(), $response->status())
                ->header('Content-Type', $response->header('Content-Type', 'application/json'));

        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi API tujuan via Proxy Prod: ' . $e->getMessage()
            ], 500);
        }
    }

    private function normalizeHeaders($headers): array
    {
        if (! is_array($headers)) {
            return [];
        }

        $normalized = [];

        foreach ($headers as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $headerName = trim($key);
                if ($headerName === '' || in_array(strtolower($headerName), ['host', 'content-length'], true)) {
                    continue;
                }

                $normalized[$headerName] = $value;
                continue;
            }

            if (is_string($value) && str_contains($value, ':')) {
                [$headerName, $headerValue] = explode(':', $value, 2);
                $headerName = trim($headerName);
                $headerValue = trim($headerValue);

                if ($headerName === '' || in_array(strtolower($headerName), ['host', 'content-length'], true)) {
                    continue;
                }

                $normalized[$headerName] = $headerValue;
            }
        }

        return $normalized;
    }
}