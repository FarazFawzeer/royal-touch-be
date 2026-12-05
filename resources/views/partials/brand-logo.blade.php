{{--
    Royal Touch logo (artwork in public/images/brand).
    @include('partials.brand-logo')                               -> full gold lockup (for dark backgrounds)
    @include('partials.brand-logo', ['mark' => true, 'tile' => 40]) -> crown emblem on an emerald tile
--}}
@php($name = setting('business_name', 'Royal Touch Cosmetics'))
@if ($mark ?? false)
    @php($tile = $tile ?? 40)
    <span class="rt-brand-tile {{ $class ?? '' }}" style="width: {{ $tile }}px; height: {{ $tile }}px; border-radius: {{ round($tile * .28) }}px;">
        <img src="{{ asset('images/brand/logo-mark.png') }}" alt="{{ $name }}">
    </span>
@else
    <img class="rt-brand-full" src="{{ asset('images/brand/logo-full.png') }}" alt="{{ $name }}" @isset($width) style="max-width: {{ $width }}px" @endisset>
@endif
