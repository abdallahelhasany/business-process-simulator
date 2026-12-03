@extends('layouts.app')
@section('title', $process ? 'Edit process' : 'New process')
@section('content')
@php
    $rows = old('steps', $process ? $process->steps->map(fn ($s) => ['name' => $s->name, 'capacity' => $s->capacity, 'min_minutes' => rtrim(rtrim(number_format($s->min_minutes, 2, '.', ''), '0'), '.'), 'max_minutes' => rtrim(rtrim(number_format($s->max_minutes, 2, '.', ''), '0'), '.')])->all() : [['name' => '', 'capacity' => 1, 'min_minutes' => '', 'max_minutes' => '']]);
@endphp
<div class="page-head"><div><h1>{{ $process ? 'Edit process' : 'New process' }}</h1><p>Steps run in the order listed. Service time is drawn between the two limits, in minutes.</p></div></div>
@if ($errors->any())<div class="alert err">Please fix the highlighted fields.</div>@endif
<form method="post" action="{{ $process ? route('processes.update', $process) : route('processes.store') }}">
    @csrf
    @if($process) @method('PUT') @endif
    <div class="card">
        <div class="field"><label for="name">Name</label><input id="name" type="text" name="name" value="{{ old('name', $process?->name) }}" required>@error('name')<div class="error">{{ $message }}</div>@enderror</div>
        <div class="field" style="margin-bottom:0"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $process?->description) }}</textarea>@error('description')<div class="error">{{ $message }}</div>@enderror</div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Steps</h2><button type="button" class="btn secondary small" id="add-step">Add step</button></div>
        @error('steps')<div class="error">{{ $message }}</div>@enderror
        <div class="steps-edit" id="steps">
            @foreach ($rows as $i => $row)
                <div class="step">
                    <span class="n">{{ $loop->iteration }}</span>
                    <div><label>Step name</label><input type="text" name="steps[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" required>@error("steps.$i.name")<div class="error">{{ $message }}</div>@enderror</div>
                    <div><label>Servers</label><input type="number" min="1" max="50" name="steps[{{ $i }}][capacity]" value="{{ $row['capacity'] ?? 1 }}" required>@error("steps.$i.capacity")<div class="error">{{ $message }}</div>@enderror</div>
                    <div><label>Fastest (min)</label><input type="number" step="0.1" min="0" name="steps[{{ $i }}][min_minutes]" value="{{ $row['min_minutes'] ?? '' }}" required>@error("steps.$i.min_minutes")<div class="error">{{ $message }}</div>@enderror</div>
                    <div><label>Slowest (min)</label><input type="number" step="0.1" min="0" name="steps[{{ $i }}][max_minutes]" value="{{ $row['max_minutes'] ?? '' }}" required>@error("steps.$i.max_minutes")<div class="error">{{ $message }}</div>@enderror</div>
                    <button type="button" class="btn danger-quiet small rm" title="Remove step">Remove</button>
                </div>
            @endforeach
        </div>
    </div>
    <div class="row-actions"><button class="btn" type="submit">Save process</button><a class="btn quiet" href="{{ $process ? route('processes.show', $process) : route('processes.index') }}">Cancel</a></div>
</form>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('steps');
    function renumber() {
        box.querySelectorAll('.step').forEach(function (row, i) {
            row.querySelector('.n').textContent = i + 1;
            row.querySelectorAll('input').forEach(function (inp) {
                inp.name = inp.name.replace(/steps\[\d+\]/, 'steps[' + i + ']');
            });
        });
    }
    document.getElementById('add-step').addEventListener('click', function () {
        var clone = box.querySelector('.step').cloneNode(true);
        clone.querySelectorAll('input').forEach(function (inp) { inp.value = inp.name.indexOf('capacity') > -1 ? 1 : ''; });
        clone.querySelectorAll('.error').forEach(function (e) { e.remove(); });
        box.appendChild(clone);
        renumber();
    });
    box.addEventListener('click', function (e) {
        if (e.target.classList.contains('rm') && box.querySelectorAll('.step').length > 1) {
            e.target.closest('.step').remove();
            renumber();
        }
    });
})();
</script>
@endpush
@endsection
