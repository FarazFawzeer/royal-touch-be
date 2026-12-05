{{-- Date range picker with quick presets. Params: $action (url), $from, $to (Carbon) --}}
@php
    $presets = [
        'Today' => [today(), today()],
        'Yesterday' => [today()->subDay(), today()->subDay()],
        'Last 7 days' => [today()->subDays(6), today()],
        'This month' => [today()->startOfMonth(), today()],
        'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        'This year' => [today()->startOfYear(), today()],
    ];
@endphp
<form class="d-flex flex-wrap gap-2 align-items-center" action="{{ $action }}" data-auto-filter="reload">
    <div class="rt-daterange"><input type="date" name="from" class="form-control" value="{{ $from->toDateString() }}" title="From"><span>to</span><input type="date" name="to" class="form-control" value="{{ $to->toDateString() }}" title="To"></div>
    <div class="btn-group btn-group-sm flex-wrap">
        @foreach ($presets as $label => [$f, $t])
            <a class="btn btn-light {{ $f->isSameDay($from) && $t->isSameDay($to) ? 'active' : '' }}" href="{{ $action }}?from={{ $f->toDateString() }}&to={{ $t->toDateString() }}">{{ $label }}</a>
        @endforeach
    </div>
</form>
