<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** QR QRIS dinamis untuk tagihan apa pun (polimorfik: formulir PMB, legalisir, UKT, dll). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qris_payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->string('order_id', 60)->unique();
            $table->unsignedBigInteger('amount');
            $table->text('qr_string');
            $table->string('qr_url')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('mode', 20);
            $table->string('gateway_transaction_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qris_payments');
    }
};
