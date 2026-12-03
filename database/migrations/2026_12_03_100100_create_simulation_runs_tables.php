<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_process_id')->constrained()->cascadeOnDelete();
            $table->foreignId('baseline_run_id')->nullable()->constrained('simulation_runs')->nullOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('seed');
            $table->unsignedInteger('case_count');
            $table->decimal('arrivals_per_hour', 10, 2);
            $table->unsignedInteger('completed_cases')->default(0);
            $table->decimal('horizon_minutes', 12, 2)->default(0);
            $table->decimal('avg_total_minutes', 12, 2)->default(0);
            $table->decimal('max_total_minutes', 12, 2)->default(0);
            $table->decimal('throughput_per_hour', 12, 3)->default(0);
            $table->unsignedSmallInteger('bottleneck_position')->nullable();
            $table->string('bottleneck_name')->nullable();
            $table->decimal('bottleneck_utilization', 6, 4)->default(0);
            $table->boolean('bottleneck_has_queue')->default(false);
            $table->boolean('bottleneck_queue_growing')->default(false);
            $table->text('bottleneck_explanation')->nullable();
            $table->timestamps();

            $table->index(['business_process_id', 'created_at']);
            $table->index('baseline_run_id');
        });

        Schema::create('run_step_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('name');
            $table->unsignedSmallInteger('capacity');
            $table->decimal('min_minutes', 8, 2);
            $table->decimal('max_minutes', 8, 2);
            $table->unsignedInteger('served');
            $table->decimal('avg_service_minutes', 12, 3);
            $table->decimal('avg_wait_minutes', 12, 3);
            $table->decimal('max_wait_minutes', 12, 3);
            $table->decimal('avg_queue_length', 12, 3);
            $table->unsignedInteger('max_queue_length');
            $table->decimal('utilization', 6, 4);
            $table->decimal('wait_share', 6, 4);

            $table->unique(['simulation_run_id', 'position']);
        });

        Schema::create('run_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('case_number');
            $table->decimal('arrived_at', 12, 3);
            $table->decimal('finished_at', 12, 3);
            $table->decimal('total_minutes', 12, 3);
            $table->decimal('wait_minutes', 12, 3);
            $table->decimal('service_minutes', 12, 3);
            $table->json('parts');

            $table->unique(['simulation_run_id', 'case_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('run_cases');
        Schema::dropIfExists('run_step_stats');
        Schema::dropIfExists('simulation_runs');
    }
};
