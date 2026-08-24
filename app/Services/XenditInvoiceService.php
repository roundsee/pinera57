<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;

class XenditInvoiceService
{
    public function createInvoice(Order $order, string $payerEmail, string $description): object
    {
        $secretKey = (string) config('services.xendit.secret_key');

        if ($secretKey === '') {
            throw new RuntimeException('XENDIT_SECRET_KEY belum diisi di .env');
        }

        Configuration::setXenditKey($secretKey);

        $invoiceApi = new InvoiceApi();
        $duration = (int) config('services.xendit.invoice_duration', 86400);

        $payload = [
            'external_id' => $order->order_number,
            'amount' => (int) $order->total,
            'payer_email' => $payerEmail,
            'description' => $description,
            'currency' => 'IDR',
            'invoice_duration' => max(3600, $duration),
            'success_redirect_url' => url('/'),
            'failure_redirect_url' => url('/checkout'),
        ];

        try {
            return $invoiceApi->createInvoice($payload);
        } catch (\Throwable $e) {
            Log::error('Xendit create invoice failed', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
