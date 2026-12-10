<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->with(['images' => fn ($query) => $query->orderByDesc('id')])
            ->latest('id')
            ->get()
            ->map(fn (Product $product) => $this->transformProduct($product));

        return response()->json($products->values());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $product = Product::create($this->buildProductAttributes($validated));

        if (array_key_exists('img', $validated)) {
            $this->syncPrimaryProductImage($product, $validated['img'] ?? null);
            $product = $product->fresh(['images']);
        }

        return response()->json([
            'message' => 'Produk berhasil dibuat.',
            'data' => $this->transformProduct($product),
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $this->validatePayload($request, $product->id);

        $product->update($this->buildProductAttributes($validated, $product));

        if (array_key_exists('img', $validated)) {
            $this->syncPrimaryProductImage($product, $validated['img'] ?? null);
        }

        $fresh = $product->fresh(['images']);

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'data' => $this->transformProduct($fresh),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'message' => 'Produk berhasil dihapus.',
        ]);
    }

    private function validatePayload(Request $request, ?int $productId = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'desc' => ['nullable', 'string'],
            'harga' => ['required', 'integer', 'min:0'],
            'hargaCoret' => ['nullable', 'integer', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'sku' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($productId),
            ],
            // Admin frontend sends `berat` as number in JSON, so accept numeric here.
            'berat' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', Rule::in(['aktif', 'draft', 'habis'])],
            'img' => ['nullable', 'string'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ]);
    }

    private function buildProductAttributes(array $validated, ?Product $existing = null): array
    {
        $status = strtolower((string) ($validated['status'] ?? 'aktif'));
        $stock = (int) $validated['stok'];

        if ($status === 'habis') {
            $stock = 0;
        }

        $isActive = $status !== 'draft';
        $name = trim((string) $validated['nama']);

        return [
            'category_id' => (int) ($validated['category_id'] ?? $existing?->category_id ?? $this->resolveDefaultCategoryId()),
            'name' => $name,
            'slug' => $this->resolveUniqueSlug($validated['slug'] ?? $name, $existing?->id),
            'short_description' => $validated['desc'] ?? null,
            'description' => $validated['desc'] ?? null,
            'price' => (int) $validated['harga'],
            'sale_price' => isset($validated['hargaCoret']) && (int) $validated['hargaCoret'] > 0
                ? (int) $validated['hargaCoret']
                : null,
            'stock' => $stock,
            'sku' => $validated['sku'] ?? null,
            'weight' => $validated['berat'] ?? null,
            'thumbnail' => $this->sanitizeThumbnail($validated['img'] ?? null),
            'is_active' => $isActive,
        ];
    }

    private function transformProduct(Product $product): array
    {
        $primaryImage = $product->relationLoaded('images')
            ? optional($product->images->first())->image_path
            : $product->images()->orderByDesc('id')->value('image_path');

        $imageUrl = $this->normalizePublicImageUrl($primaryImage ?? $product->thumbnail);

        return [
            'id' => $product->id,
            'nama' => $product->name,
            'harga' => (int) $product->price,
            'hargaCoret' => $product->sale_price !== null ? (int) $product->sale_price : null,
            'stok' => (int) $product->stock,
            'sku' => $product->sku,
            'berat' => $product->weight,
            'desc' => $product->short_description ?? $product->description,
            'status' => $this->toFrontendStatus($product),
            'img' => $imageUrl,
        ];
    }

    private function toFrontendStatus(Product $product): string
    {
        if (! $product->is_active) {
            return 'draft';
        }

        if ((int) $product->stock <= 0) {
            return 'habis';
        }

        return 'aktif';
    }

    private function resolveDefaultCategoryId(): int
    {
        $category = Category::query()->orderBy('id')->first();

        if ($category) {
            return (int) $category->id;
        }

        $name = 'Produk Utama';
        $slug = 'produk-utama';

        $counter = 1;
        while (Category::where('slug', $slug)->exists()) {
            $counter++;
            $slug = 'produk-utama-' . $counter;
        }

        return (int) Category::create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => 0,
        ])->id;
    }

    private function resolveUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'produk';
        $slug = $base;
        $counter = 1;

        while (
            Product::query()
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $counter++;
            $slug = $base . '-' . $counter;
        }

        return $slug;
    }

    private function sanitizeThumbnail(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        // Avoid storing long base64 blobs in products.thumbnail (VARCHAR).
        if (Str::startsWith($trimmed, 'data:image/')) {
            return null;
        }

        return $trimmed;
    }

    private function syncPrimaryProductImage(Product $product, ?string $rawImage): void
    {
        $incoming = trim((string) ($rawImage ?? ''));

        if ($incoming === '') {
            $product->images()->delete();
            $product->forceFill(['thumbnail' => null])->save();

            return;
        }

        $imagePath = $this->normalizeIncomingImagePath($incoming);
        if ($imagePath === null) {
            return;
        }

        // Keep exactly one current product image so UI always uses the latest saved file.
        $product->images()->delete();
        $product->images()->create([
            'image_path' => $imagePath,
            'sort_order' => 0,
        ]);

        $product->forceFill(['thumbnail' => $imagePath])->save();
    }

    private function normalizeIncomingImagePath(string $value): ?string
    {
        if (Str::startsWith($value, 'data:image/')) {
            return $this->storeBase64ProductImage($value);
        }

        return $this->sanitizeThumbnail($value);
    }

    private function storeBase64ProductImage(string $dataUri): ?string
    {
        if (! preg_match('/^data:image\/(.+?);base64,(.+)$/', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            return null;
        }

        // Guard rails for very large inline images.
        if (strlen($binary) > 8 * 1024 * 1024) {
            return null;
        }

        $extensionRaw = strtolower(trim($matches[1]));
        $extension = match ($extensionRaw) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            'gif' => 'gif',
            'svg+xml' => 'svg',
            default => 'png',
        };

        $relativePath = 'products/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . $extension;

        Storage::disk('public')->put($relativePath, $binary);

        return $relativePath;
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
