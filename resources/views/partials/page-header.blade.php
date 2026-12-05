{{-- Page title with optional action buttons: @include('partials.page-header', ['title' => 'Products', 'actions' => '...html...']) --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 mt-2">
    <div>
        <h4 class="mb-0">{{ $title }}</h4>
        @isset($subtitle)
            <p class="text-muted mb-0 small">{{ $subtitle }}</p>
        @endisset
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{!! $actions !!}</div>
    @endisset
</div>
