<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('is_active');
            $table->string('email')->nullable()->after('phone');
            $table->string('address')->nullable()->after('email');
            $table->string('kecamatan')->nullable()->after('address');
            $table->string('kabupaten')->nullable()->after('kecamatan');
            $table->string('provinsi')->nullable()->after('kabupaten');
            $table->decimal('latitude', 10, 8)->nullable()->after('provinsi');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->json('navbar_config')->nullable()->after('longitude');
            $table->json('features_enabled')->nullable()->after('navbar_config');
            $table->string('subscription_plan')->default('free')->after('features_enabled');
            $table->timestamp('subscription_expires_at')->nullable()->after('subscription_plan');
            $table->bigInteger('storage_used_bytes')->default(0)->after('subscription_expires_at');
            $table->timestamp('storage_calculated_at')->nullable()->after('storage_used_bytes');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'email',
                'address',
                'kecamatan',
                'kabupaten',
                'provinsi',
                'latitude',
                'longitude',
                'navbar_config',
                'features_enabled',
                'subscription_plan',
                'subscription_expires_at',
                'storage_used_bytes',
                'storage_calculated_at',
            ]);
        });
    }
};
