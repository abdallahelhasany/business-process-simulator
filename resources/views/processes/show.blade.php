@extends('layouts.app')
@section('title', $process->name)
@section('content')
<div class="page-head">
    <div><h1>{{ $process->name }}</h1>@if($process->description)<p>{{ $process->description }}</p>@endif</div>
    <div class="row-actions">
        <a class="btn secondary" href="{{ route('processes.edit', $process) }}">Edit steps</a>
        <form method="post" action="{{ route('processes.destroy', $process) }}" class="inline" onsubmit="return confirm('Delete this process and all its runs?')">@csrf @method('DELETE')<button class="btn danger-quiet" type="submit">Delete</button></form>
    </div>
</div>
<div class="grid main-side">
    <div class="stack">
        <div class="card">
            <div class="card-head"><h2>Steps</h2></div>
            <div class="table-wrap"><table>
                <thead><tr><th>#</th><th>Step</th><th class="num">Servers</th><th class="num">Service time</th></tr></thead>
                <tbody>@foreach ($process->steps as $s)<tr><td>{{ $s->position }}</td><td>{{ $s->name }}</td><td class="num">{{ $s->capacity }}</td><td class="num">{{ \App\Support\Format::minutes($s->min_minutes) }} to {{ \App\Support\Format::minutes($s->max_minutes) }}</td></tr>@endforeach</tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-head"><h2>Runs</h2></div>
            @if ($runs->isEmpty())
                <div class="empty">No runs yet. Start one on the right.</div>
            @else
                @include('partials.run-table', ['runs' => $runs])
                @if ($runs->count() > 1)
                <form method="get" action="{{ route('compare') }}" class="row-actions" style="margin-top:20px">
                    <select name="base" style="width:auto">@foreach($runs as $r)<option value="{{ $r->id }}">#{{ $r->id }} {{ $r->name }}</option>@endforeach</select>
                    <span class="muted">against</span>
                    <select name="other" style="width:auto">@foreach($runs as $r)<option value="{{ $r->id }}" @selected($loop->index === 0)>#{{ $r->id }} {{ $r->name }}</option>@endforeach</select>
                    <button class="btn secondary small" type="submit">Compare</button>
                </form>
                @endif
            @endif
        </div>
    </div>
    <div class="card" style="align-self:start">
        <h2 style="margin-bottom:16px">Run a simulation</h2>
        <form method="post" action="{{ route('runs.store', $process) }}">
            @csrf
            <div class="field"><label for="name">Run name</label><input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Optional">@error('name')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="case_count">Cases</label><input id="case_count" type="number" name="case_count" min="1" max="2000" value="{{ old('case_count', 200) }}" required>@error('case_count')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="arrivals_per_hour">Arrivals per hour</label><input id="arrivals_per_hour" type="number" step="0.1" min="0.1" name="arrivals_per_hour" value="{{ old('arrivals_per_hour', 12) }}" required>@error('arrivals_per_hour')<div class="error">{{ $message }}</div>@enderror<div class="hint">Mean rate. Gaps between cases are random.</div></div>
            <div class="field"><label for="seed">Seed</label><input id="seed" type="number" name="seed" min="0" max="4294967295" value="{{ old('seed') }}" placeholder="Random">@error('seed')<div class="error">{{ $message }}</div>@enderror<div class="hint">The same seed gives the same run. It is saved with the run.</div></div>
            <button class="btn" type="submit">Run simulation</button>
        </form>
    </div>
</div>
@endsection
