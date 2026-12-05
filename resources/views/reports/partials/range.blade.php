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
<form class="d-flex flex-wrap gap-2 align-items-center" action="{{ $action }}">
    <input type="date" name="from" class="form-control" style="width:auto" value="{{ $from->toDateString() }}">
    <span>to</span>
    <input type="date" name="to" class="form-control" style="width:auto" value="{{ $to->toDateString() }}">
    <button class="btn btn-primary">Show</button>
    <div class="btn-group btn-group-sm flex-wrap">
        @foreach ($presets as $label => [$f, $t])
            <a class="btn btn-light {{ $f->isSameDay($from) && $t->isSameDay($to) ? 'active' : '' }}" href="{{ $action }}?from={{ $f->toDateString() }}&to={{ $t->toDateString() }}">{{ $label }}</a>
        @endforeach
    </div>
</form>
