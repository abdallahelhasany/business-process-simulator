<?php

namespace App\Actions;

use App\Models\BusinessProcess;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveProcess
{
    /**
     * Create a process, or replace the name and steps of an existing one.
     * Past runs keep their own snapshot of the steps, so editing never rewrites history.
     *
     * @param  array{name:string,description?:?string,steps:list<array<string,mixed>>}  $data
     */
    public function handle(User $user, array $data, ?BusinessProcess $process = null): BusinessProcess
    {
        return DB::transaction(function () use ($user, $data, $process) {
            $process ??= new BusinessProcess(['user_id' => $user->id]);
            $process->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();

            $process->steps()->delete();
            foreach (array_values($data['steps']) as $i => $step) {
                $process->steps()->create([
                    'position' => $i + 1,
                    'name' => $step['name'],
                    'capacity' => (int) $step['capacity'],
                    'min_minutes' => $step['min_minutes'],
                    'max_minutes' => $step['max_minutes'],
                ]);
            }

            return $process->load('steps');
        });
    }
}
