<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->integer('total_population')->default(0);
            $table->integer('total_families')->default(0);
            $table->integer('total_rt')->default(0);
            $table->integer('total_rw')->default(0);
            $table->integer('total_umkm')->default(0);
            $table->json('population_by_gender')->nullable();
            $table->json('population_by_age')->nullable();
            $table->json('population_by_education')->nullable();
            $table->json('population_by_occupation')->nullable();
            $table->integer('year');
            $table->timestamps();

            $table->unique(['tenant_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_statistics');
    }
};
