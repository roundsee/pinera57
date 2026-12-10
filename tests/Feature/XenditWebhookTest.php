<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\XenditInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XenditWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.xendit.callback_token', 'test-callback-token');
    }

    public function test_paid_webhook_marks_order_as_paid(): void
    {
        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order))
            ->assertOk()
            ->assertJson(['message' => 'Webhook processed']);

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('inv_test_1', $order->xendit_invoice_id);

        $invoice = XenditInvoice::where('xendit_id', 'inv_test_1')->first();
        $this->assertNotNull($invoice);
        $this->assertSame('PAID', $invoice->status);
        $this->assertSame(120000, (int) $invoice->amount);
        $this->assertIsArray($invoice->payload);
    }

    public function test_invalid_callback_token_is_rejected(): void
    {
        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order), 'token-salah')
            ->assertStatus(401);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(0, XenditInvoice::count());
    }

    public function test_unconfigured_callback_token_rejects_webhook(): void
    {
        config()->set('services.xendit.callback_token', '');

        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order))
            ->assertStatus(503);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order, ['amount' => 1]))
            ->assertStatus(422);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(0, XenditInvoice::count());
    }

    public function test_late_pending_webhook_does_not_downgrade_paid_order(): void
    {
        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order))->assertOk();
        $this->postWebhook($this->webhookPayload($order, ['status' => 'PENDING', 'paid_at' => null]))
            ->assertOk();

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_expired_webhook_does_not_cancel_paid_order(): void
    {
        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order))->assertOk();
        $this->postWebhook($this->webhookPayload($order, ['status' => 'EXPIRED']))
            ->assertOk();

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $order->status);
    }

    public function test_expired_webhook_cancels_pending_order(): void
    {
        $order = $this->createOrder();

        $this->postWebhook($this->webhookPayload($order, ['status' => 'EXPIRED']))
            ->assertOk();

        $order->refresh();

        $this->assertSame('expired', $order->payment_status);
        $this->assertSame('cancelled', $order->status);
    }

    private function createOrder(): Order
    {
        return Order::create([
            'order_number' => 'PIN-TEST-0001',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'xendit_invoice',
            'subtotal' => 100000,
            'shipping_cost' => 20000,
            'discount' => 0,
            'total' => 120000,
        ]);
    }

    private function webhookPayload(Order $order, array $overrides = []): array
    {
        return array_merge([
            'id' => 'inv_test_1',
            'external_id' => $order->order_number,
            'status' => 'PAID',
            'amount' => (int) $order->total,
            'payment_method' => 'BANK_TRANSFER',
            'invoice_url' => 'https://checkout.xendit.co/web/inv_test_1',
            'paid_at' => '2026-12-09T10:00:00.000Z',
        ], $overrides);
    }

    private function postWebhook(array $payload, ?string $token = 'test-callback-token')
    {
        $headers = $token === null ? [] : ['x-callback-token' => $token];

        return $this->withHeaders($headers)->postJson('/api/xendit/webhook/invoice', $payload);
    }
}
