<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunStepStat extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'min_minutes' => 'float', 'max_minutes' => 'float', 'avg_service_minutes' => 'float',
            'avg_wait_minutes' => 'float', 'max_wait_minutes' => 'float', 'avg_queue_length' => 'float',
            'utilization' => 'float', 'wait_share' => 'float',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(SimulationRun::class, 'simulation_run_id');
    }
}
