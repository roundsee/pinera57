<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'image' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('site/' . now()->format('Y/m'), 'public');

            return response()->json([
                'message' => 'Gambar berhasil diunggah.',
                'url' => '/uploads/' . $path,
                'path' => $path,
            ]);
        }

        $dataUri = (string) $request->input('image', '');

        if ($dataUri !== '') {
            $path = $this->storeBase64Image($dataUri);

            if ($path !== null) {
                return response()->json([
                    'message' => 'Gambar berhasil diunggah.',
                    'url' => '/uploads/' . $path,
                    'path' => $path,
                ]);
            }
        }

        return response()->json([
            'message' => 'File gambar tidak ditemukan atau formatnya tidak didukung.',
        ], 422);
    }

    private function storeBase64Image(string $dataUri): ?string
    {
        if (! preg_match('/^data:image\/(.+?);base64,(.+)$/', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || $binary === '' || strlen($binary) > 8 * 1024 * 1024) {
            return null;
        }

        $extension = match (strtolower(trim($matches[1]))) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            'gif' => 'gif',
            default => 'png',
        };

        $relativePath = 'site/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . $extension;
        Storage::disk('public')->put($relativePath, $binary);

        return $relativePath;
    }
}
