<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->text('description')->nullable()->after('venue');
        });

        Schema::table('checklist_items', function (Blueprint $table) {
            $table->string('category', 60)->nullable()->after('template_id');
            $table->string('priority', 20)->default('medium')->after('due_date');
            $table->text('notes')->nullable()->after('status');
            $table->boolean('is_customer_visible')->default(false)->after('notes');
        });

        Schema::table('timelines', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->after('event_id')->constrained('users')->nullOnDelete();
            $table->boolean('is_customer_visible')->default(false)->after('status');
        });

        Schema::table('rundown_items', function (Blueprint $table) {
            $table->string('location', 150)->nullable()->after('activity');
        });

        Schema::create('event_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->text('description');
            $table->boolean('is_customer_visible')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_activity_logs');

        Schema::table('rundown_items', function (Blueprint $table) {
            $table->dropColumn('location');
        });

        Schema::table('timelines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn('is_customer_visible');
        });

        Schema::table('checklist_items', function (Blueprint $table) {
            $table->dropColumn(['category', 'priority', 'notes', 'is_customer_visible']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
