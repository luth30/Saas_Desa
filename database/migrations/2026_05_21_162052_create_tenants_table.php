<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();

            $table->string('name');

            $table->string('slug')
                ->unique();

            $table->string('domain')
                ->unique();

            $table->string('logo')
                ->nullable();

            $table->string('primary_color')
                ->default('#16a34a');

            $table->string('secondary_color')
                ->default('#15803d');

            $table->string('hero_title')
                ->nullable();

            $table->string('hero_video')
                ->nullable();

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};