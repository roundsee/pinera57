<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ProductCatalogController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->with(['images' => fn ($query) => $query->orderByDesc('id')])
            ->where('is_active', true)
            ->latest('id')
            ->get()
            ->map(function (Product $product) {
                $primaryImage = optional($product->images->first())->image_path ?? $product->thumbnail;

                return [
                    'id' => $product->id,
                    'nama' => $product->name,
                    'harga' => (int) $product->price,
                    'hargaCoret' => $product->sale_price !== null ? (int) $product->sale_price : null,
                    'stok' => (int) $product->stock,
                    'sku' => $product->sku,
                    'berat' => $product->weight,
                    'desc' => $product->short_description ?? $product->description,
                    'status' => ((int) $product->stock <= 0) ? 'habis' : 'aktif',
                    'img' => $this->normalizePublicImageUrl($primaryImage),
                ];
            });

        return response()->json($products->values());
    }

    private function normalizePublicImageUrl(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim(str_replace('\\', '/', $value));
        if ($trimmed === '') {
            return null;
        }

        $trimmed = preg_replace('/\?.*$/', '', $trimmed) ?? $trimmed;

        if (preg_match('/^[a-zA-Z]:\//', $trimmed) === 1) {
            $marker = '/storage/app/public/';
            $pos = stripos($trimmed, $marker);
            if ($pos !== false) {
                $trimmed = substr($trimmed, $pos + strlen($marker));
            }
        }

        if (Str::startsWith($trimmed, 'data:image/')) {
            return $trimmed;
        }

        if (Str::startsWith($trimmed, ['http://', 'https://', '//'])) {
            $path = parse_url($trimmed, PHP_URL_PATH);

            if (is_string($path) && $path !== '') {
                if (Str::startsWith($path, '/uploads/')) {
                    return $path;
                }

                if (Str::startsWith($path, '/storage/')) {
                    return '/uploads/' . ltrim(Str::after($path, '/storage/'), '/');
                }
            }

            return $trimmed;
        }

        if (Str::startsWith($trimmed, '/uploads/')) {
            return $trimmed;
        }

        if (Str::startsWith($trimmed, '/storage/')) {
            return '/uploads/' . ltrim(Str::after($trimmed, '/storage/'), '/');
        }

        if (Str::startsWith($trimmed, 'storage/app/public/')) {
            $trimmed = Str::after($trimmed, 'storage/app/public/');
        }

        if (Str::startsWith($trimmed, 'app/public/')) {
            $trimmed = Str::after($trimmed, 'app/public/');
        }

        if (Str::startsWith($trimmed, 'public/')) {
            $trimmed = Str::after($trimmed, 'public/');
        }

        if (Str::startsWith($trimmed, 'uploads/')) {
            return '/' . $trimmed;
        }

        if (Str::startsWith($trimmed, 'storage/')) {
            return '/uploads/' . ltrim(Str::after($trimmed, 'storage/'), '/');
        }

        return '/uploads/' . ltrim($trimmed, '/');
    }
}
