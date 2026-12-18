<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_payments', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_ref', 40)->unique();
            $table->string('public_token', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_contact', 120)->nullable();
            $table->string('title', 160);
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('unique_code')->default(0);
            $table->unsignedBigInteger('total_pay')->index();
            $table->boolean('use_unique_code')->default(true);
            $table->string('status', 24)->default('pending')->index();
            $table->string('payment_method', 32)->default('qris');
            $table->string('verified_source', 120)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('listener_payload')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'total_pay'], 'idx_custom_payments_status_total_pay');
            $table->index(['customer_id', 'status'], 'idx_custom_payments_customer_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_payments');
    }
};
