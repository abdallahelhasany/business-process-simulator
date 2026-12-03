@extends('layouts.app')
@section('title', $run->name)
@php use App\Support\Format; $maxTotal = max($run->max_total_minutes, 0.0001); @endphp
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $run->name }}</h1>
        <p><a href="{{ route('processes.show', $run->process) }}">{{ $run->process->name }}</a> · seed {{ $run->seed }} · {{ number_format($run->case_count) }} cases at {{ rtrim(rtrim(number_format($run->arrivals_per_hour, 2), '0'), '.') }} per hour
        @if($run->baseline) · what-if of <a href="{{ route('runs.show', $run->baseline) }}">run #{{ $run->baseline->id }}</a> @endif</p>
    </div>
    <form method="post" action="{{ route('runs.destroy', $run) }}" onsubmit="return confirm('Delete this run?')">@csrf @method('DELETE')<button class="btn danger-quiet" type="submit">Delete run</button></form>
</div>

<div class="grid cols-4" style="margin-bottom:16px">
    <div class="stat"><div class="label">Average total time</div><div class="value">{{ Format::minutes($run->avg_total_minutes) }}</div><div class="sub">longest {{ Format::minutes($run->max_total_minutes) }}</div></div>
    <div class="stat"><div class="label">Throughput</div><div class="value">{{ number_format($run->throughput_per_hour, 1) }}/h</div><div class="sub">{{ number_format($run->completed_cases) }} cases in {{ Format::minutes($run->horizon_minutes) }}</div></div>
    <div class="stat"><div class="label">Bottleneck</div><div class="value">{{ $run->bottleneck_name ?? 'None' }}</div><div class="sub">step {{ $run->bottleneck_position ?? '-' }}</div></div>
    <div class="stat"><div class="label">Bottleneck utilization</div><div class="value">{{ Format::percent($run->bottleneck_utilization) }}</div><div class="sub">{{ $run->bottleneck_queue_growing ? 'queue growing' : ($run->bottleneck_has_queue ? 'queue forms' : 'no queue') }}</div></div>
</div>

<div class="callout {{ $run->bottleneck_has_queue ? '' : 'calm' }}" id="bottleneck-callout" style="margin-bottom:16px">
    <div class="title"><span>{{ $run->bottleneck_has_queue ? 'Bottleneck found' : 'No real bottleneck at this load' }}</span>@if($run->bottleneck_name)<span class="badge {{ $run->bottleneck_has_queue ? 'danger' : 'ok' }}">{{ $run->bottleneck_name }}</span>@endif</div>
    <p>{{ $run->bottleneck_explanation }}</p>
</div>

<div class="card">
    <div class="card-head"><h2>Steps</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Step</th><th class="num">Servers</th><th class="num">Avg service</th><th class="num">Avg wait before</th><th class="num">Longest wait</th><th class="num">Avg queue</th><th class="num">Peak queue</th><th style="min-width:180px">Utilization</th></tr></thead>
        <tbody>
        @foreach ($run->stepStats as $s)
            @php $hot = $s->position === $run->bottleneck_position && $run->bottleneck_has_queue; @endphp
            <tr @class(['is-bottleneck' => $hot])>
                <td>{{ $s->position }}</td>
                <td>{{ $s->name }} @if($s->position === $run->bottleneck_position)<span class="badge {{ $hot ? 'danger' : 'ok' }}">bottleneck</span>@endif</td>
                <td class="num">{{ $s->capacity }}</td>
                <td class="num">{{ Format::minutes($s->avg_service_minutes) }}</td>
                <td class="num">{{ Format::minutes($s->avg_wait_minutes) }}</td>
                <td class="num">{{ Format::minutes($s->max_wait_minutes) }}</td>
                <td class="num">{{ number_format($s->avg_queue_length, 2) }}</td>
                <td class="num">{{ $s->max_queue_length }}</td>
                <td><div class="bar-row"><div class="bar {{ $s->utilization >= 0.9 ? 'hot' : ($s->utilization >= 0.75 ? 'mid' : '') }}"><span style="width:{{ min(100, $s->utilization * 100) }}%"></span></div><span class="pct">{{ Format::percent($s->utilization) }}</span></div></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>

<div class="card">
    <div class="card-head"><h2>Where cases spent their time</h2>
        <div class="legend"><span><i style="background:var(--mist)"></i>Waiting</span>@foreach ($run->stepStats as $s)<span><i style="background:var(--{{ $loop->odd ? 'brand' : 'sky' }})"></i>{{ $s->name }}</span>@endforeach</div>
    </div>
    @if ($cases->isEmpty())
        <div class="empty">No cases in this run.</div>
    @else
    <div class="timeline">
        @foreach ($cases as $c)
            <div class="case">
                <div class="case-line">
                    <span class="id">Case {{ $c->case_number }}</span>
                    <div class="scale"><div class="case-bar" style="width:{{ max(2, $c->total_minutes / $maxTotal * 100) }}%">
                        @foreach ($c->parts as $i => $p)
                            @if($p['wait'] > 0)<span class="seg wait" style="flex:{{ $p['wait'] }}" title="Waited {{ Format::minutes($p['wait']) }} before {{ $p['name'] }}"></span>@endif
                            <span class="seg s{{ $i % 2 === 0 ? 1 : 2 }}" style="flex:{{ max($p['service'], 0.0001) }}" title="{{ $p['name'] }}: {{ Format::minutes($p['service']) }}"></span>
                        @endforeach
                    </div></div>
                    <span class="tot">{{ Format::minutes($c->total_minutes) }}</span>
                </div>
                <details><summary>Breakdown</summary>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Step</th><th class="num">Ready at</th><th class="num">Waited</th><th class="num">Started</th><th class="num">Worked</th><th class="num">Finished</th></tr></thead>
                        <tbody>@foreach ($c->parts as $p)<tr><td>{{ $p['name'] }}</td><td class="num">{{ number_format($p['arrived'], 1) }}</td><td class="num">{{ Format::minutes($p['wait']) }}</td><td class="num">{{ number_format($p['started'], 1) }}</td><td class="num">{{ Format::minutes($p['service']) }}</td><td class="num">{{ number_format($p['finished'], 1) }}</td></tr>@endforeach
                        <tr><td><strong>Total</strong></td><td></td><td class="num">{{ Format::minutes($c->wait_minutes) }}</td><td></td><td class="num">{{ Format::minutes($c->service_minutes) }}</td><td class="num"><strong>{{ Format::minutes($c->total_minutes) }}</strong></td></tr></tbody>
                    </table></div>
                </details>
            </div>
        @endforeach
    </div>
    {{ $cases->links() }}
    @endif
</div>

<div class="grid cols-2">
    <div class="card">
        <h2 style="margin-bottom:4px">What if</h2>
        <p class="muted" style="margin-bottom:16px">Change server counts and re-run with the same seed, cases and arrival rate. The new run is saved and compared side by side.</p>
        @error('capacities')<div class="alert err">{{ $message }}</div>@enderror
        <form method="post" action="{{ route('runs.what-if', $run) }}">
            @csrf
            @foreach ($run->stepStats as $s)
                <div class="field" style="display:grid;grid-template-columns:1fr 90px;gap:12px;align-items:center;margin-bottom:10px">
                    <label for="cap{{ $s->position }}" style="margin:0">{{ $s->position }}. {{ $s->name }} <span class="muted small">(now {{ $s->capacity }})</span></label>
                    <input id="cap{{ $s->position }}" type="number" min="1" max="50" name="capacities[{{ $s->position }}]" value="{{ old('capacities.'.$s->position, $s->capacity) }}">
                </div>
            @endforeach
            <button class="btn" type="submit" style="margin-top:8px">Run what-if and compare</button>
        </form>
    </div>
    <div class="card">
        <h2 style="margin-bottom:12px">What-if runs of this one</h2>
        @forelse ($whatIfs as $w)
            <div style="padding:8px 0;border-bottom:1px solid var(--line)"><a href="{{ route('runs.show', $w) }}">{{ $w->name }}</a>
                <div class="small muted">{{ Format::minutes($w->avg_total_minutes) }} avg · <a href="{{ route('compare', ['base' => $run->id, 'other' => $w->id]) }}">compare</a></div></div>
        @empty
            <div class="empty">None yet.</div>
        @endforelse
    </div>
</div>
@endsection
