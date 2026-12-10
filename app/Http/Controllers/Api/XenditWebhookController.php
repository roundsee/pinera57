<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\XenditInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    public function invoice(Request $request): JsonResponse
    {
        $callbackToken = (string) config('services.xendit.callback_token');
        $incomingToken = (string) $request->header('x-callback-token');

        if ($callbackToken === '') {
            Log::error('Xendit webhook ditolak: XENDIT_CALLBACK_TOKEN belum dikonfigurasi.');

            return response()->json(['message' => 'Callback token belum dikonfigurasi'], 503);
        }

        if (! hash_equals($callbackToken, $incomingToken)) {
            return response()->json(['message' => 'Invalid callback token'], 401);
        }

        $payload = $request->all();
        $xenditId = (string) ($payload['id'] ?? '');
        $orderNumber = (string) ($payload['external_id'] ?? '');
        $status = strtoupper((string) ($payload['status'] ?? 'PENDING'));

        if ($xenditId === '' || $orderNumber === '') {
            return response()->json(['message' => 'Invalid webhook payload'], 422);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $amount = (int) ($payload['amount'] ?? 0);

        if ($amount !== (int) $order->total) {
            Log::warning('Xendit webhook amount mismatch', [
                'order_number' => $order->order_number,
                'expected' => (int) $order->total,
                'received' => $amount,
                'xendit_id' => $xenditId,
            ]);

            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        $paymentStatus = $this->mapPaymentStatus($status);

        DB::transaction(function () use ($order, $xenditId, $status, $payload, $paymentStatus, $amount) {
            $invoice = XenditInvoice::firstOrNew(['xendit_id' => $xenditId]);

            $invoice->fill([
                'order_id' => $order->id,
                'status' => $status,
                'payment_method' => $payload['payment_method'] ?? $invoice->payment_method,
                'amount' => $amount,
                'invoice_url' => (string) ($payload['invoice_url'] ?? $order->xendit_invoice_url ?? $invoice->invoice_url ?? ''),
                'payload' => $payload,
                'expires_at' => $payload['expiry_date'] ?? $invoice->expires_at,
            ]);

            if (! empty($payload['paid_at'])) {
                $invoice->paid_at = $payload['paid_at'];
            }

            $invoice->save();

            $this->applyOrderStatus($order, $paymentStatus, $payload, $xenditId);
        });

        return response()->json(['message' => 'Webhook processed']);
    }

    private function applyOrderStatus(Order $order, string $paymentStatus, array $payload, string $xenditId): void
    {
        $updates = [
            'xendit_invoice_id' => $xenditId,
            'xendit_invoice_url' => $payload['invoice_url'] ?? $order->xendit_invoice_url,
        ];

        if ($paymentStatus === 'paid') {
            if ($order->payment_status !== 'paid') {
                $updates['payment_status'] = 'paid';
                $updates['payment_method'] = $payload['payment_method'] ?? $order->payment_method;
                $updates['paid_at'] = ! empty($payload['paid_at']) ? $payload['paid_at'] : now();
            }

            // Jangan turunkan status yang sudah lebih jauh (diproses/dikirim/selesai).
            if (! in_array($order->status, ['processing', 'shipped', 'completed'], true)) {
                $updates['status'] = 'paid';
            }
        } elseif ($paymentStatus === 'unpaid') {
            // Webhook PENDING yang datang terlambat tidak boleh menimpa status terminal.
            if ($order->payment_status === 'unpaid') {
                $updates['payment_status'] = 'unpaid';
            }
        } else {
            // expired / failed
            if (! in_array($order->payment_status, ['paid', 'expired', 'failed'], true)) {
                $updates['payment_status'] = $paymentStatus;

                if ($order->status === 'pending') {
                    $updates['status'] = 'cancelled';
                }
            }
        }

        $order->update($updates);
    }

    private function mapPaymentStatus(string $xenditStatus): string
    {
        return match ($xenditStatus) {
            'PAID', 'SETTLED' => 'paid',
            'EXPIRED' => 'expired',
            'FAILED' => 'failed',
            default => 'unpaid',
        };
    }
}
