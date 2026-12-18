<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('status', 'idx_bookings_status');
            $table->index('event_date', 'idx_bookings_event_date');
            $table->index('created_at', 'idx_bookings_created_at');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->index('status', 'idx_invoices_status');
            $table->index('due_date', 'idx_invoices_due_date');
            $table->index('issued_at', 'idx_invoices_issued_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index('status', 'idx_payments_status');
            $table->index('verified_at', 'idx_payments_verified_at');
            $table->index('payment_date', 'idx_payments_payment_date');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->index('status', 'idx_events_status');
            $table->index('start_date', 'idx_events_start_date');
        });

        Schema::table('checklist_items', function (Blueprint $table) {
            $table->index(['event_id', 'status'], 'idx_checklist_event_status');
            $table->index('due_date', 'idx_checklist_due_date');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['module', 'created_at'], 'idx_audit_module_created');
            $table->index('created_at', 'idx_audit_created_at');
        });

        Schema::table('event_activity_logs', function (Blueprint $table) {
            $table->index('created_at', 'idx_event_activity_created_at');
        });

        Schema::table('booking_status_histories', function (Blueprint $table) {
            $table->index('created_at', 'idx_booking_history_created_at');
        });
    }

    public function down(): void
    {
        Schema::table('booking_status_histories', function (Blueprint $table) {
            $table->dropIndex('idx_booking_history_created_at');
        });

        Schema::table('event_activity_logs', function (Blueprint $table) {
            $table->dropIndex('idx_event_activity_created_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_module_created');
            $table->dropIndex('idx_audit_created_at');
        });

        Schema::table('checklist_items', function (Blueprint $table) {
            $table->dropIndex('idx_checklist_event_status');
            $table->dropIndex('idx_checklist_due_date');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('idx_events_status');
            $table->dropIndex('idx_events_start_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_payments_status');
            $table->dropIndex('idx_payments_verified_at');
            $table->dropIndex('idx_payments_payment_date');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('idx_invoices_status');
            $table->dropIndex('idx_invoices_due_date');
            $table->dropIndex('idx_invoices_issued_at');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_status');
            $table->dropIndex('idx_bookings_event_date');
            $table->dropIndex('idx_bookings_created_at');
        });
    }
};
