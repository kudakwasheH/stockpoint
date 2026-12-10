<x-layouts.app :title="'Report: '.$reports[$report]">
    <x-slot:actions>
        @can('reports.export')
            <a class="btn" href="{{ route('reports.export', ['report' => $report] + request()->query()) }}">Export CSV</a>
        @endcan
    </x-slot:actions>
    <nav class="flex flex-wrap gap-2">
        @foreach ($reports as $slug => $label)
            <a href="{{ route('reports.index', ['report' => $slug] + request()->except('page')) }}" @class(['btn btn-sm', 'btn-secondary' => $slug !== $report])>{{ $label }}</a>
        @endforeach
    </nav>
    <form action="{{ route('reports.index', $report) }}" class="card flex flex-wrap items-end gap-3" x-data="{ preset: '{{ $preset }}' }">
        <x-field label="Period" name="preset" x-model="preset" :value="$preset" :options="['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', 'custom' => 'Custom']" />
        <div x-show="preset === 'custom'" x-cloak class="flex gap-3">
            <x-field label="From" name="from" type="date" :value="$filters['from']" />
            <x-field label="To" name="to" type="date" :value="$filters['to']" />
        </div>
        <x-field label="Branch" name="branch_id" :value="$filters['branch_id']" :options="$branches->pluck('name', 'id')" placeholder="All branches" />
        <button class="btn btn-secondary">Apply</button>
    </form>

    <x-table :paginator="$rows">
        <thead><tr>@foreach ($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach (array_keys($columns) as $key)
                        @php($value = $row[$key] ?? null)
                        <td @class(['num !text-left' => is_int($value) || is_float($value)])>{{ is_float($value) ? number_format($value, 2) : ($value ?? '—') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td>No data for this period.</td></tr>
            @endforelse
        </tbody>
    </x-table>

    @if ($exports->isNotEmpty())
        <section class="card space-y-1 text-sm">
            <h2 class="font-semibold">Your exports</h2>
            @foreach ($exports as $export)
                <p>{{ $reports[$export->report] }} · {{ $export->created_at->format('d M H:i') }} ·
                    @if ($export->status === 'ready')<a class="link" href="{{ route('reports.download', $export) }}">Download</a>@else{{ $export->status }}@endif
                </p>
            @endforeach
        </section>
    @endif
</x-layouts.app>
