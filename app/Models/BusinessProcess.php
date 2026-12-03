<?php

namespace App\Models;

use App\Simulation\StepDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessProcess extends Model
{
    protected $fillable = ['user_id', 'name', 'description'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ProcessStep::class)->orderBy('position');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(SimulationRun::class)->latest('id');
    }

    /** @return list<StepDefinition> */
    public function stepDefinitions(): array
    {
        return $this->steps->map(fn (ProcessStep $s) => $s->toDefinition())->all();
    }
}
