<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clients', static function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->string('name');
            $table->string('cpf', 11)->unique();
            $table->string('email', 254);
            $table->string('phone', 11)->nullable();
            $table->string('driver_license_number', 11);
            $table->date('driver_license_expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
