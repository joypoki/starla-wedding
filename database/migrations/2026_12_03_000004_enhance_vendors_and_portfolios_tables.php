<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('city', 120)->nullable()->after('address');
            $table->string('website', 255)->nullable()->after('email');
            $table->text('services_offered')->nullable()->after('description');
            $table->string('image', 255)->nullable()->after('services_offered');
            $table->boolean('is_contact_public')->default(false)->after('status');
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id')->constrained('vendors')->nullOnDelete();
            $table->string('category', 100)->nullable()->after('slug');
            $table->unsignedInteger('sort_order')->default(0)->after('is_featured');
            $table->boolean('is_active')->default(true)->after('status');
        });

        Schema::table('event_vendors', function (Blueprint $table) {
            $table->string('vendor_name_snapshot', 150)->nullable()->after('vendor_id');
            $table->string('vendor_category_snapshot', 100)->nullable()->after('vendor_name_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('event_vendors', function (Blueprint $table) {
            $table->dropColumn(['vendor_name_snapshot', 'vendor_category_snapshot']);
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn(['category', 'sort_order', 'is_active']);
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['city', 'website', 'services_offered', 'image', 'is_contact_public']);
        });
    }
};
