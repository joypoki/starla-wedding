<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->restrictOnDelete();
            $table->string('event_name', 150);
            $table->string('bride_name', 150)->nullable();
            $table->string('groom_name', 150)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('venue')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('status', 30)->default('planning');
            // planning, ongoing, completed, cancelled
            $table->timestamps();
        });

        Schema::create('event_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->string('assignment', 150)->nullable();
            $table->dateTime('assigned_at')->nullable();
            $table->string('status', 30)->default('assigned');
            // assigned, active, completed
            $table->timestamps();

            $table->unique(['event_id', 'staff_id']);
        });

        Schema::create('event_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->text('service_description')->nullable();
            $table->decimal('agreed_price', 15, 2)->nullable();
            $table->string('status', 30)->default('assigned');
            // assigned, confirmed, completed
            $table->timestamps();

            $table->unique(['event_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_vendors');
        Schema::dropIfExists('event_staff');
        Schema::dropIfExists('events');
    }
};
