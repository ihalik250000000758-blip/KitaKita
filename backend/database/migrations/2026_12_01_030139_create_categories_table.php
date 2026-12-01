<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();                                   // BIGINT UNSIGNED PK AUTO_INCREMENT
            $table->string('name');                         // VARCHAR(255) NOT NULL
            $table->enum('type', ['sale', 'expense']);      // ENUM('sale','expense') NOT NULL
            $table->timestamps();                           // created_at / updated_at (nullable)

            $table->unique(['name', 'type']);               // UNIQUE together
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};