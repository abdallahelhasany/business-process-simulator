@extends('layouts.app')
@section('title', 'Processes')
@section('content')
<div class="page-head">
    <div><h1>Processes</h1><p>Ordered steps with capacity and service time.</p></div>
    <a class="btn" href="{{ route('processes.create') }}">New process</a>
</div>
@forelse ($processes as $p)
    <div class="card">
        <div class="card-head" style="margin-bottom:8px">
            <div><h2><a href="{{ route('processes.show', $p) }}">{{ $p->name }}</a></h2>@if($p->description)<div class="muted">{{ $p->description }}</div>@endif</div>
            <span class="badge">{{ $p->runs_count }} runs</span>
        </div>
        <div class="muted">@foreach ($p->steps as $s){{ $s->name }} ({{ $s->capacity }})@if(! $loop->last) &rarr; @endif @endforeach</div>
    </div>
@empty
    <div class="empty card">No processes yet.</div>
@endforelse
@endsection
