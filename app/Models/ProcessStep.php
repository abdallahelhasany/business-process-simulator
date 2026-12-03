<?php

namespace App\Models;

use App\Simulation\StepDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessStep extends Model
{
    protected $fillable = ['business_process_id', 'position', 'name', 'capacity', 'min_minutes', 'max_minutes'];

    protected function casts(): array
    {
        return ['min_minutes' => 'float', 'max_minutes' => 'float', 'capacity' => 'integer'];
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(BusinessProcess::class, 'business_process_id');
    }

    public function toDefinition(): StepDefinition
    {
        return new StepDefinition($this->name, $this->capacity, $this->min_minutes, $this->max_minutes);
    }
}
