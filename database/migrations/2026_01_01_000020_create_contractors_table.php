<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contractors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->enum('type', ['general', 'fuel'])->default('general');
            $table->string('tin_no', 50)->nullable();
            $table->string('bin_no', 50)->nullable()->unique();
            $table->string('phone', 50)->nullable();
            $table->string('address', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractors');
    }
};
