@extends('layouts.vertical', ['subtitle' => $report['title']])

@php($q = ['from' => $from->toDateString(), 'to' => $to->toDateString()])

@section('content')
    @include('partials.page-header', [
        'title' => $report['title'],
        'subtitle' => empty($report['no_dates']) ? $from->format('d M Y').' – '.$to->format('d M Y') : 'As of '.now()->format('d M Y, h:i A'),
        'actions' => '<a href="'.route('admin.reports.export', [$type, 'xlsx'] + $q).'" class="btn btn-soft-success">Download Excel</a>'
            .'<a href="'.route('admin.reports.export', [$type, 'pdf'] + $q).'" class="btn btn-soft-danger">Download PDF</a>',
    ])

    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.reports.index', $q) }}">← Overview</a></li>
        @foreach ($reportTypes as $k => $l)
            <li class="nav-item"><a class="nav-link {{ $k === $type ? 'active' : '' }}" href="{{ route('admin.reports.show', [$k] + $q) }}">{{ $l }}</a></li>
        @endforeach
    </ul>

    @if (empty($report['no_dates']))
        <div class="card"><div class="card-body">@include('reports.partials.range', ['action' => route('admin.reports.show', $type)])</div></div>
    @endif

    <div class="row g-3 mb-1">
        @foreach ($report['summary'] as $label => $value)
            <div class="col-sm-6 col-xl"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1 small">{{ $label }}</p><h5 class="mb-0">{{ $value }}</h5></div></div></div>
        @endforeach
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr>@foreach ($report['headings'] as $i => $h)<th class="{{ in_array($i, $report['money']) || $i > 0 && is_numeric($report['rows'][0][$i] ?? null) ? 'num' : '' }}">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        @php($isTotal = in_array($row[0], ['TOTAL', 'NET PROFIT', 'Gross profit'], true))
                        <tr class="{{ $isTotal ? 'fw-bold table-light' : '' }}">
                            @foreach ($row as $i => $cell)
                                @if (in_array($i, $report['money']))
                                    <td class="num {{ is_numeric($cell) && $cell < 0 ? 'text-danger' : '' }}">{{ $cell === '' ? '' : money($cell) }}</td>
                                @else
                                    <td class="{{ is_int($cell) ? 'num' : '' }}">{{ $cell }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['headings']) }}" class="text-center text-muted py-5">Nothing to show for this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
