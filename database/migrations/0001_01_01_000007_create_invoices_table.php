<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->decimal('total_amount', 15, 2);
            $table->date('due_date');
            $table->string('status', 30)->default('unpaid');
            // unpaid, partial, paid, overdue
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->string('payment_code', 50)->unique();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 50)->nullable();
            $table->dateTime('payment_date');
            $table->string('proof_image')->nullable();
            $table->string('status', 30)->default('pending');
            // pending, verified, rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
