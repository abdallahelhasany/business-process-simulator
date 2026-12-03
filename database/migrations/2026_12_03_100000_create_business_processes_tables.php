<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('process_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_process_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('name');
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->decimal('min_minutes', 8, 2);
            $table->decimal('max_minutes', 8, 2);
            $table->timestamps();

            $table->unique(['business_process_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_steps');
        Schema::dropIfExists('business_processes');
    }
};
