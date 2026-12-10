<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\XenditInvoice;
use App\Services\XenditInvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function store(Request $request, XenditInvoiceService $xenditInvoiceService): JsonResponse
    {
        $validated = $request->validate([
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.phone' => ['required', 'string', 'max:50'],
            'customer.email' => ['required', 'email', 'max:255'],
            'customer.address' => ['required', 'string'],
            'customer.city' => ['required', 'string', 'max:255'],
            'customer.province' => ['required', 'string', 'max:255'],
            'customer.postal_code' => ['required', 'string', 'max:20'],
            'customer.notes' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'shipping.courier' => ['nullable', 'string', 'max:50'],
            'shipping.cost' => ['nullable', 'integer', 'min:0'],
            'shipping.quote_token' => ['required', 'string', 'max:255'],
            'shipping.service_code' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.price' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.thumbnail' => ['nullable', 'string', 'max:2048'],
        ]);

        $shippingQuote = $this->resolveShippingQuote($validated);

        $subtotal = collect($validated['items'])->sum(fn ($item) => ((int) $item['price']) * ((int) $item['qty']));
        $shippingCost = (int) $shippingQuote['cost'];
        $discount = 0;
        $total = $subtotal + $shippingCost - $discount;

        if ($total < 1) {
            return response()->json([
                'message' => 'Total pesanan tidak valid.',
            ], 422);
        }

        $order = DB::transaction(function () use ($validated, $subtotal, $shippingCost, $discount, $total, $shippingQuote) {
            $customer = $validated['customer'];

            $address = Address::create([
                'recipient_name' => $customer['name'],
                'phone' => $customer['phone'],
                'province' => $customer['province'],
                'city' => $customer['city'],
                'district' => $customer['city'],
                'postal_code' => $customer['postal_code'],
                'street_address' => $customer['address'],
            ]);

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'address_id' => $address->id,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => (string) ($validated['payment_method'] ?? 'xendit_invoice'),
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'discount' => $discount,
                'total' => $total,
                'shipping_snapshot' => [
                    'recipient_name' => $customer['name'],
                    'phone' => $customer['phone'],
                    'province' => $customer['province'],
                    'city' => $customer['city'],
                    'district' => $customer['city'],
                    'postal_code' => $customer['postal_code'],
                    'street_address' => $customer['address'],
                    'courier' => $shippingQuote['courier'],
                    'service_code' => $shippingQuote['service_code'],
                    'estimation' => $shippingQuote['estimation'],
                ],
                'notes' => $customer['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['name'],
                    'product_thumbnail' => $item['thumbnail'] ?? null,
                    'price' => (int) $item['price'],
                    'qty' => (int) $item['qty'],
                    'subtotal' => ((int) $item['price']) * ((int) $item['qty']),
                ]);
            }

            return $order;
        });

        $invoice = $xenditInvoiceService->createInvoice(
            $order,
            (string) data_get($validated, 'customer.email'),
            'Pembayaran pesanan ' . $order->order_number
        );

        DB::transaction(function () use ($order, $invoice) {
            XenditInvoice::updateOrCreate(
                ['xendit_id' => $invoice->getId()],
                [
                    'order_id' => $order->id,
                    'status' => $invoice->getStatus(),
                    'payment_method' => $invoice->getPaymentMethod(),
                    'amount' => (int) $invoice->getAmount(),
                    'invoice_url' => $invoice->getInvoiceUrl(),
                    'payload' => $invoice->jsonSerialize(),
                    'paid_at' => null,
                    'expires_at' => $invoice->getExpiryDate(),
                ]
            );

            $order->update([
                'xendit_invoice_id' => $invoice->getId(),
                'xendit_invoice_url' => $invoice->getInvoiceUrl(),
            ]);
        });

        return response()->json([
            'message' => 'Checkout berhasil dibuat.',
            'order_number' => $order->order_number,
            'invoice_id' => $invoice->getId(),
            'invoice_url' => $invoice->getInvoiceUrl(),
            'amount' => (int) $order->total,
        ]);
    }

    private function resolveShippingQuote(array $validated): array
    {
        $quoteToken = (string) data_get($validated, 'shipping.quote_token', '');
        $serviceCode = (string) data_get($validated, 'shipping.service_code', '');
        $cacheKey = 'checkout:shipping_quote:' . $quoteToken;

        $quote = Cache::get($cacheKey);
        if (! is_array($quote) || ! isset($quote['options']) || ! is_array($quote['options'])) {
            abort(response()->json([
                'message' => 'Sesi ongkir sudah kedaluwarsa. Silakan cek ongkir lagi.',
            ], 422));
        }

        $customerPostal = preg_replace('/\D+/', '', (string) data_get($validated, 'customer.postal_code', ''));
        $quotedPostal = (string) ($quote['postal_code'] ?? '');

        if ($customerPostal === '' || $quotedPostal === '' || substr($customerPostal, 0, 5) !== substr($quotedPostal, 0, 5)) {
            abort(response()->json([
                'message' => 'Kode pos checkout berbeda dengan hasil cek ongkir. Silakan cek ulang.',
            ], 422));
        }

        $selected = collect($quote['options'])
            ->first(fn ($item) => (string) ($item['service_code'] ?? '') === $serviceCode);

        if (! is_array($selected)) {
            abort(response()->json([
                'message' => 'Layanan ongkir tidak valid. Silakan cek ongkir lagi.',
            ], 422));
        }

        return [
            'service_code' => (string) ($selected['service_code'] ?? ''),
            'courier' => trim((string) ($selected['service_name'] ?? 'POS') . ' (' . (string) ($selected['service_code'] ?? '') . ')'),
            'cost' => max(0, (int) ($selected['cost'] ?? 0)),
            'estimation' => (string) ($selected['estimation'] ?? ''),
        ];
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'PIN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
