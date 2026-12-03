<div class="table-wrap">
<table>
    <thead><tr><th>Run</th>@if($showProcess ?? false)<th>Process</th>@endif<th class="num">Cases</th><th class="num">Per hour</th><th class="num">Avg total time</th><th class="num">Throughput</th><th>Bottleneck</th><th>Seed</th></tr></thead>
    <tbody>
    @foreach ($runs as $r)
        <tr>
            <td><a href="{{ route('runs.show', $r) }}">{{ $r->name }}</a>@if($r->baseline_run_id)<span class="badge brand" style="margin-left:6px">what-if</span>@endif<div class="muted small">{{ $r->created_at->format('M j, H:i') }}</div></td>
            @if($showProcess ?? false)<td>{{ $r->process->name }}</td>@endif
            <td class="num">{{ number_format($r->completed_cases) }}</td>
            <td class="num">{{ rtrim(rtrim(number_format($r->arrivals_per_hour, 2), '0'), '.') }}</td>
            <td class="num">{{ \App\Support\Format::minutes($r->avg_total_minutes) }}</td>
            <td class="num">{{ number_format($r->throughput_per_hour, 1) }}/h</td>
            <td>@if($r->bottleneck_name){{ $r->bottleneck_name }} <span class="badge {{ $r->bottleneck_has_queue ? 'danger' : 'ok' }}">{{ \App\Support\Format::percent($r->bottleneck_utilization) }}</span>@else<span class="muted">none</span>@endif</td>
            <td class="num muted">{{ $r->seed }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
