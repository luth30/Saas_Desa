<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete();

            $table->string('role')
                ->default('warga')
                ->after('password');

            $table->string('phone')
                ->nullable()
                ->after('role');

            $table->string('avatar')
                ->nullable()
                ->after('phone');

            $table->string('nik')
                ->nullable()
                ->after('avatar');

            $table->string('rt')
                ->nullable()
                ->after('nik');

            $table->string('rw')
                ->nullable()
                ->after('rt');

            $table->boolean('is_active')
                ->default(true)
                ->after('rw');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn([
                'tenant_id',
                'role',
                'phone',
                'avatar',
                'nik',
                'rt',
                'rw',
                'is_active',
            ]);
        });
    }
};
