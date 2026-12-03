@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
    <div><h1>Dashboard</h1><p>Every saved run with its headline numbers.</p></div>
    <a class="btn" href="{{ route('processes.create') }}">New process</a>
</div>
<div class="grid cols-3" style="margin-bottom:16px">
    <div class="stat"><div class="label">Processes</div><div class="value">{{ $totals['processes'] }}</div></div>
    <div class="stat"><div class="label">Saved runs</div><div class="value">{{ $totals['runs'] }}</div></div>
    <div class="stat"><div class="label">Cases simulated</div><div class="value">{{ number_format($totals['cases']) }}</div></div>
</div>
<div class="card">
    <div class="card-head"><h2>Runs</h2></div>
    @if ($runs->isEmpty())
        <div class="empty">No runs yet. Open a process and run a simulation.</div>
    @else
        @include('partials.run-table', ['runs' => $runs, 'showProcess' => true])
        <div class="pagination-wrap">{{ $runs->links() }}</div>
    @endif
</div>
<div class="card">
    <div class="card-head"><h2>Processes</h2><a href="{{ route('processes.index') }}" class="small">All processes</a></div>
    @forelse ($processes as $p)
        <div class="card-head" style="margin:0;padding:10px 0;border-bottom:1px solid var(--line)">
            <div><a href="{{ route('processes.show', $p) }}">{{ $p->name }}</a><div class="muted small">{{ $p->steps_count }} steps, {{ $p->runs_count }} runs</div></div>
        </div>
    @empty
        <div class="empty">Define your first process to start.</div>
    @endforelse
</div>
@endsection
