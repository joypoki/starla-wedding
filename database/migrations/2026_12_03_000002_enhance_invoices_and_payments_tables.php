<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->unique('booking_id');
            $table->timestamp('issued_at')->nullable()->after('due_date');
            $table->timestamp('cancelled_at')->nullable()->after('status');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            $table->text('notes')->nullable()->after('cancellation_reason');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('submitted_by')->nullable()->after('invoice_id')->constrained('users')->nullOnDelete();
            $table->string('reference_number', 100)->nullable()->after('payment_method');
            $table->text('rejection_reason')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn(['reference_number', 'rejection_reason']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['booking_id']);
            $table->dropColumn(['issued_at', 'cancelled_at', 'cancellation_reason', 'notes']);
        });
    }
};
