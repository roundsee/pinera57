<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('xendit_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('xendit_id')->unique();
            $table->string('status'); // PENDING, PAID, EXPIRED, etc
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('invoice_url');
            $table->json('payload')->nullable(); // full Xendit response
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xendit_invoices');
    }
};
