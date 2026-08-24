<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TestimonialController extends Controller
{
    public function index(): JsonResponse
    {
        $testimonials = Testimonial::query()
            ->latest('id')
            ->get()
            ->map(fn (Testimonial $testimonial) => $this->transformTestimonial($testimonial));

        return response()->json($testimonials->values());
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->resolvePayload($request, true);

        $testimonial = Testimonial::create($payload);

        return response()->json([
            'message' => 'Testimoni berhasil dibuat.',
            'data' => $this->transformTestimonial($testimonial),
        ], 201);
    }

    public function update(Request $request, Testimonial $testimonial): JsonResponse
    {
        $payload = $this->resolvePayload($request, false);

        $testimonial->update($payload);

        return response()->json([
            'message' => 'Testimoni berhasil diperbarui.',
            'data' => $this->transformTestimonial($testimonial->fresh()),
        ]);
    }

    public function destroy(Testimonial $testimonial): JsonResponse
    {
        $testimonial->delete();

        return response()->json([
            'message' => 'Testimoni berhasil dihapus.',
        ]);
    }

    private function resolvePayload(Request $request, bool $creating): array
    {
        $validated = $request->validate([
            'nama' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'kota' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'isi' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'max:50'],
            'visible' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
        ]);

        $name = trim((string) ($validated['nama'] ?? $validated['name'] ?? ''));
        $content = trim((string) ($validated['isi'] ?? $validated['content'] ?? ''));

        if ($creating && ($name === '' || $content === '')) {
            throw ValidationException::withMessages([
                'nama' => 'Nama dan isi testimoni wajib diisi.',
                'isi' => 'Nama dan isi testimoni wajib diisi.',
            ]);
        }

        $payload = [];

        if ($name !== '') {
            $payload['name'] = $name;
        }

        if (array_key_exists('kota', $validated) || array_key_exists('location', $validated)) {
            $payload['location'] = $validated['kota'] ?? $validated['location'] ?? null;
        }

        if (array_key_exists('rating', $validated) && $validated['rating'] !== null) {
            $payload['rating'] = (int) $validated['rating'];
        } elseif ($creating) {
            $payload['rating'] = 5;
        }

        if ($content !== '') {
            $payload['content'] = $content;
        }

        if (array_key_exists('visible', $validated) || array_key_exists('is_visible', $validated) || array_key_exists('status', $validated)) {
            $payload['is_visible'] = $this->resolveVisibility($validated);
        } elseif ($creating) {
            $payload['is_visible'] = true;
        }

        return $payload;
    }

    private function resolveVisibility(array $validated): bool
    {
        if (array_key_exists('visible', $validated) && $validated['visible'] !== null) {
            return (bool) $validated['visible'];
        }

        if (array_key_exists('is_visible', $validated) && $validated['is_visible'] !== null) {
            return (bool) $validated['is_visible'];
        }

        $status = strtolower(trim((string) ($validated['status'] ?? '')));
        return in_array($status, ['tampil', 'aktif', 'visible', 'show'], true);
    }

    private function transformTestimonial(Testimonial $testimonial): array
    {
        return [
            'id' => $testimonial->id,
            'nama' => $testimonial->name,
            'kota' => $testimonial->location,
            'rating' => (int) $testimonial->rating,
            'isi' => $testimonial->content,
            'status' => $testimonial->is_visible ? 'tampil' : 'sembunyi',
            'visible' => (bool) $testimonial->is_visible,
            'img' => null,
        ];
    }
}
