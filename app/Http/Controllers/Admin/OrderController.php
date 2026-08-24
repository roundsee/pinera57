<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** @var array<string, string> */
    private const FRONT_TO_DB_STATUS = [
        'pending' => 'pending',
        'diproses' => 'processing',
        'dikirim' => 'shipped',
        'selesai' => 'completed',
        'batal' => 'cancelled',
        'processing' => 'processing',
        'shipped' => 'shipped',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
        'paid' => 'paid',
    ];

    /** @var array<string, string> */
    private const DB_TO_FRONT_STATUS = [
        'pending' => 'pending',
        'paid' => 'diproses',
        'processing' => 'diproses',
        'shipped' => 'dikirim',
        'completed' => 'selesai',
        'cancelled' => 'batal',
    ];

    public function index(): JsonResponse
    {
        $orders = Order::query()
            ->with(['address', 'user', 'items', 'invoices'])
            ->latest('id')
            ->get()
            ->map(fn (Order $order) => $this->transformOrder($order));

        return response()->json($orders->values());
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $statusInput = strtolower(trim($validated['status']));
        $dbStatus = self::FRONT_TO_DB_STATUS[$statusInput] ?? null;

        if ($dbStatus === null) {
            return response()->json([
                'message' => 'Status order tidak valid.',
            ], 422);
        }

        $order = $this->findOrderByIdentifier($id);

        $order->update([
            'status' => $dbStatus,
        ]);

        return response()->json([
            'message' => 'Status order berhasil diperbarui.',
            'data' => $this->transformOrder($order->fresh(['address', 'user', 'items', 'invoices'])),
        ]);
    }

    private function findOrderByIdentifier(string $id): Order
    {
        return Order::query()
            ->where('order_number', $id)
            ->when(is_numeric($id), fn ($query) => $query->orWhere('id', (int) $id))
            ->firstOrFail();
    }

    private function transformOrder(Order $order): array
    {
        $snapshot = is_array($order->shipping_snapshot) ? $order->shipping_snapshot : [];

        $recipientName = $snapshot['recipient_name']
            ?? $order->address?->recipient_name
            ?? $order->user?->name
            ?? '-';

        $phone = $snapshot['phone']
            ?? $order->address?->phone
            ?? '-';

        $email = $order->user?->email
            ?? $this->resolveEmailFromInvoice($order)
            ?? '-';

        $address = $snapshot['street_address']
            ?? $order->address?->street_address
            ?? '-';

        $city = $snapshot['city']
            ?? $order->address?->city
            ?? '-';

        $province = $snapshot['province']
            ?? $order->address?->province
            ?? '-';

        $qty = (int) $order->items->sum('qty');

        $productSummary = $order->items
            ->pluck('product_name')
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        if ($productSummary === '') {
            $productSummary = sprintf('%d item', max($qty, 1));
        }

        $paymentMethod = $order->payment_method ?: '-';
        $formattedDate = optional($order->created_at)->format('Y-m-d');
        $status = self::DB_TO_FRONT_STATUS[$order->status] ?? 'pending';

        return [
            'id' => $order->order_number,
            'db_id' => $order->id,
            'nomor' => $order->order_number,
            'tanggal' => $formattedDate,
            'pelanggan' => $recipientName,
            'nama' => $recipientName,
            'email' => $email,
            'hp' => $phone,
            'alamat' => $address,
            'kota' => $city,
            'prov' => $province,
            'items' => $qty,
            'qty' => $qty,
            'produk' => $productSummary,
            'total' => (int) $order->total,
            'metode' => $paymentMethod,
            'bayar' => $paymentMethod,
            'tgl' => $formattedDate,
            'status' => $status,
        ];
    }

    private function resolveEmailFromInvoice(Order $order): ?string
    {
        $invoice = $order->invoices->sortByDesc('id')->first();
        if (! $invoice || ! is_array($invoice->payload)) {
            return null;
        }

        return $invoice->payload['payer_email']
            ?? data_get($invoice->payload, 'customer.email')
            ?? null;
    }
}
