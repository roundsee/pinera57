<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\XenditInvoice;
use App\Services\XenditInvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use Xendit\Invoice\Invoice;

class CheckoutXenditTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_order_and_xendit_invoice(): void
    {
        Cache::put('checkout:shipping_quote:quote-token-1', [
            'postal_code' => '23895',
            'options' => [
                [
                    'service_code' => 'REG',
                    'service_name' => 'POS Reguler',
                    'cost' => 20000,
                    'estimation' => '2-3 hari',
                ],
            ],
        ]);

        $invoice = new Invoice([
            'id' => 'inv_checkout_1',
            'status' => 'PENDING',
            'amount' => 270000,
            'invoice_url' => 'https://checkout.xendit.co/web/inv_checkout_1',
            'expiry_date' => '2026-12-10T10:00:00.000Z',
        ]);

        $this->mock(XenditInvoiceService::class, function ($mock) use ($invoice) {
            $mock->shouldReceive('createInvoice')->once()->andReturn($invoice);
        });

        $response = $this->postJson('/api/checkout', [
            'customer' => [
                'name' => 'Customer Test',
                'phone' => '081234567890',
                'email' => 'customer.test@example.com',
                'address' => 'Jl. Test No. 57',
                'city' => 'Banda Aceh',
                'province' => 'Aceh',
                'postal_code' => '23895',
            ],
            'payment_method' => 'xendit_invoice',
            'shipping' => [
                'quote_token' => 'quote-token-1',
                'service_code' => 'REG',
                'cost' => 20000,
            ],
            'items' => [
                ['name' => 'Produk A', 'price' => 120000, 'qty' => 1],
                ['name' => 'Produk B', 'price' => 55000, 'qty' => 2],
            ],
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'invoice_id' => 'inv_checkout_1',
                'invoice_url' => 'https://checkout.xendit.co/web/inv_checkout_1',
                'amount' => 250000,
            ]);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('xendit_invoices', 1);

        $order = Order::first();
        $this->assertSame(250000, (int) $order->total);
        $this->assertSame('inv_checkout_1', $order->xendit_invoice_id);
        $this->assertSame('https://checkout.xendit.co/web/inv_checkout_1', $order->xendit_invoice_url);

        $invoiceRow = XenditInvoice::first();
        $this->assertSame('PENDING', $invoiceRow->status);
        $this->assertSame(270000, (int) $invoiceRow->amount);
    }

    public function test_checkout_rejects_stale_shipping_quote(): void
    {
        $this->mock(XenditInvoiceService::class, function ($mock) {
            $mock->shouldNotReceive('createInvoice');
        });

        $this->postJson('/api/checkout', [
            'customer' => [
                'name' => 'Customer Test',
                'phone' => '081234567890',
                'email' => 'customer.test@example.com',
                'address' => 'Jl. Test No. 57',
                'city' => 'Banda Aceh',
                'province' => 'Aceh',
                'postal_code' => '23895',
            ],
            'payment_method' => 'xendit_invoice',
            'shipping' => [
                'quote_token' => 'quote-token-kedaluwarsa',
                'service_code' => 'REG',
            ],
            'items' => [
                ['name' => 'Produk A', 'price' => 120000, 'qty' => 1],
            ],
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }
}
