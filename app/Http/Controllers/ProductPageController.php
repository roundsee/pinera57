<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductPageController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->with(['images' => fn ($query) => $query->orderByDesc('id')])
            ->where('is_active', true)
            ->latest('id')
            ->get()
            ->map(function (Product $product): Product {
                $primaryImage = optional($product->images->first())->image_path ?? $product->thumbnail;
                $product->setAttribute('image_url', $this->normalizePublicImageUrl($primaryImage));

                return $product;
            });

        return view('products.index', [
            'products' => $products,
        ]);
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
