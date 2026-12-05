{{-- Shows the uploaded business logo (Settings), otherwise a text wordmark. --}}
@php($logo = setting('logo'))
@if ($logo)
    <img src="{{ asset($logo) }}" alt="{{ setting('business_name') }}" style="max-height: {{ $height ?? 36 }}px; max-width: 100%;">
@else
    <span class="rt-wordmark" style="font-size: {{ $size ?? 20 }}px;">
        <span class="rt-crown">♛</span> {{ $short ?? false ? 'RT' : setting('business_name') }}
    </span>
@endif
