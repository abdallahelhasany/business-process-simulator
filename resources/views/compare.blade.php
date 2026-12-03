@extends('layouts.app')
@section('title', 'Compare runs')
@php use App\Support\Format; @endphp
@section('content')
@php
    // For time and queue numbers lower is better, for throughput higher is better.
    $cls = fn (float $change, bool $higherBetter) => abs($change) < 1e-9 ? 'same' : (($change > 0) === $higherBetter ? 'good' : 'bad');
@endphp
<div class="page-head"><div><h1>Compare runs</h1><p>{{ $base->process->name }}</p></div></div>

<div class="compare-head" style="margin-bottom:16px">
    <div class="card" style="padding:20px 24px"><div class="muted small">Baseline</div><h3><a href="{{ route('runs.show', $base) }}">#{{ $base->id }} {{ $base->name }}</a></h3><div class="muted small">seed {{ $base->seed }} · {{ number_format($base->case_count) }} cases · {{ rtrim(rtrim(number_format($base->arrivals_per_hour, 2), '0'), '.') }}/h</div></div>
    <div class="card" style="padding:20px 24px;margin-top:0"><div class="muted small">Compared</div><h3><a href="{{ route('runs.show', $other) }}">#{{ $other->id }} {{ $other->name }}</a></h3><div class="muted small">seed {{ $other->seed }} · {{ number_format($other->case_count) }} cases · {{ rtrim(rtrim(number_format($other->arrivals_per_hour, 2), '0'), '.') }}/h</div></div>
</div>

@unless ($diff['same_inputs'])
    <div class="alert err">These runs used different seeds, case counts or arrival rates, so differences are not only caused by the process change.</div>
@endunless

<div class="callout {{ $diff['bottleneck_moved'] ? 'calm' : '' }}" id="bottleneck-compare" style="margin-bottom:16px">
    <div class="title"><span>{{ $diff['bottleneck_moved'] ? 'Bottleneck moved' : 'Bottleneck did not move' }}</span></div>
    <p>{{ $diff['bottleneck_summary'] }}</p>
</div>

<div class="big-compare" style="margin-bottom:16px">
    <div class="stat"><div class="label">Throughput per hour</div><div class="pair"><span class="a">{{ number_format($diff['throughput']['base'], 1) }}</span><span class="b">{{ number_format($diff['throughput']['other'], 1) }}</span></div><div class="delta {{ $cls($diff['throughput']['change'], true) }}">{{ Format::signed($diff['throughput']['change']) }}@if($diff['throughput']['percent'] !== null) ({{ Format::signed($diff['throughput']['percent'], 0) }}%)@endif</div></div>
    <div class="stat"><div class="label">Average total time</div><div class="pair"><span class="a">{{ Format::minutes($diff['avg_total']['base']) }}</span><span class="b">{{ Format::minutes($diff['avg_total']['other']) }}</span></div><div class="delta {{ $cls($diff['avg_total']['change'], false) }}">{{ Format::signed($diff['avg_total']['change']) }} min @if($diff['avg_total']['percent'] !== null) ({{ Format::signed($diff['avg_total']['percent'], 0) }}%)@endif</div></div>
    <div class="stat"><div class="label">Longest case</div><div class="pair"><span class="a">{{ Format::minutes($diff['max_total']['base']) }}</span><span class="b">{{ Format::minutes($diff['max_total']['other']) }}</span></div><div class="delta {{ $cls($diff['max_total']['change'], false) }}">{{ Format::signed($diff['max_total']['change']) }} min</div></div>
</div>

<div class="card">
    <div class="card-head"><h2>Step by step</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Step</th><th class="num">Servers</th><th class="num">Utilization</th><th class="num">Avg wait before</th><th class="num">Peak queue</th></tr></thead>
        <tbody>
        @foreach ($diff['steps'] as $r)
            <tr>
                <td>{{ $r['position'] }}. {{ $r['base_name'] }}
                    @if($r['position'] === $base->bottleneck_position)<span class="badge danger">baseline bottleneck</span>@endif
                    @if($r['position'] === $other->bottleneck_position)<span class="badge brand">new bottleneck</span>@endif</td>
                <td class="num">{{ $r['base_capacity'] }} &rarr; <strong>{{ $r['other_capacity'] ?? '-' }}</strong></td>
                <td class="num">{{ Format::percent($r['base_utilization']) }} &rarr; <strong>{{ $r['other_utilization'] !== null ? Format::percent($r['other_utilization']) : '-' }}</strong></td>
                <td class="num">{{ Format::minutes($r['base_wait']) }} &rarr; <strong>{{ $r['other_wait'] !== null ? Format::minutes($r['other_wait']) : '-' }}</strong></td>
                <td class="num">{{ $r['base_queue'] }} &rarr; <strong>{{ $r['other_queue'] ?? '-' }}</strong></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>

<div class="card">
    <div class="card-head"><h2>Utilization side by side</h2><div class="legend"><span><i style="background:var(--sky)"></i>#{{ $base->id }}</span><span><i style="background:var(--brand)"></i>#{{ $other->id }}</span></div></div>
    <div class="step-chart">
        @foreach ($diff['steps'] as $r)
            <div class="row">
                <div class="name">{{ $r['base_name'] }}<small>{{ $r['base_capacity'] }} &rarr; {{ $r['other_capacity'] ?? '-' }} servers</small></div>
                <div style="display:grid;gap:6px">
                    <div class="bar-row"><div class="bar"><span style="width:{{ min(100, $r['base_utilization'] * 100) }}%;background:var(--sky)"></span></div><span class="pct">{{ Format::percent($r['base_utilization']) }}</span></div>
                    <div class="bar-row"><div class="bar"><span style="width:{{ min(100, ($r['other_utilization'] ?? 0) * 100) }}%"></span></div><span class="pct">{{ Format::percent($r['other_utilization'] ?? 0) }}</span></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
