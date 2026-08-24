<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\XenditInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class XenditWebhookController extends Controller
{
    public function invoice(Request $request): JsonResponse
    {
        $callbackToken = (string) config('services.xendit.callback_token');
        $incomingToken = (string) $request->header('x-callback-token');

        if ($callbackToken !== '' && $incomingToken !== $callbackToken) {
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

        [$paymentStatus, $orderStatus] = $this->mapStatus($status);

        DB::transaction(function () use ($order, $xenditId, $status, $payload, $paymentStatus, $orderStatus) {
            XenditInvoice::updateOrCreate(
                ['xendit_id' => $xenditId],
                [
                    'order_id' => $order->id,
                    'status' => $status,
                    'payment_method' => $payload['payment_method'] ?? null,
                    'amount' => (int) ($payload['amount'] ?? $order->total),
                    'invoice_url' => (string) ($payload['invoice_url'] ?? $order->xendit_invoice_url ?? ''),
                    'payload' => $payload,
                    'paid_at' => $payload['paid_at'] ?? null,
                    'expires_at' => $payload['expiry_date'] ?? null,
                ]
            );

            $order->update([
                'payment_status' => $paymentStatus,
                'status' => $orderStatus,
                'payment_method' => $payload['payment_method'] ?? $order->payment_method,
                'paid_at' => $paymentStatus === 'paid' ? ($payload['paid_at'] ?? now()) : $order->paid_at,
                'xendit_invoice_id' => $xenditId,
                'xendit_invoice_url' => $payload['invoice_url'] ?? $order->xendit_invoice_url,
            ]);
        });

        return response()->json(['message' => 'Webhook processed']);
    }

    private function mapStatus(string $xenditStatus): array
    {
        return match ($xenditStatus) {
            'PAID', 'SETTLED' => ['paid', 'paid'],
            'EXPIRED' => ['expired', 'cancelled'],
            'FAILED' => ['failed', 'cancelled'],
            default => ['unpaid', 'pending'],
        };
    }
}
