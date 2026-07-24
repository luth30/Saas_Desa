<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            // Add tracking code for status lookup
            $table->string('tracking_code')->nullable()->unique()->after('status');

            // Add reporter info for guest submissions
            $table->string('reporter_name')->nullable()->after('tracking_code');
            $table->string('reporter_phone', 20)->nullable()->after('reporter_name');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['tracking_code', 'reporter_name', 'reporter_phone']);
        });
    }
};
