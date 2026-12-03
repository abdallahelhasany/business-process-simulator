<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunCase extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'arrived_at' => 'float', 'finished_at' => 'float', 'total_minutes' => 'float',
            'wait_minutes' => 'float', 'service_minutes' => 'float', 'parts' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(SimulationRun::class, 'simulation_run_id');
    }
}
