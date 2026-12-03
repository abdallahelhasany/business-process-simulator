<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulationRun extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'seed' => 'integer',
            'arrivals_per_hour' => 'float',
            'horizon_minutes' => 'float',
            'avg_total_minutes' => 'float',
            'max_total_minutes' => 'float',
            'throughput_per_hour' => 'float',
            'bottleneck_utilization' => 'float',
            'bottleneck_has_queue' => 'boolean',
            'bottleneck_queue_growing' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(BusinessProcess::class, 'business_process_id');
    }

    public function baseline(): BelongsTo
    {
        return $this->belongsTo(self::class, 'baseline_run_id');
    }

    public function whatIfs(): HasMany
    {
        return $this->hasMany(self::class, 'baseline_run_id');
    }

    public function stepStats(): HasMany
    {
        return $this->hasMany(RunStepStat::class)->orderBy('position');
    }

    public function cases(): HasMany
    {
        return $this->hasMany(RunCase::class)->orderBy('case_number');
    }
}
