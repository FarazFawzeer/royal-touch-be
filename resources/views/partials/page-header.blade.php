{{-- Page title with optional action buttons: @include('partials.page-header', ['title' => 'Products', 'actions' => '...html...']) --}}
<div class="rt-page-head">
    <div class="min-w-0">
        <h4>{{ $title }}</h4>
        @isset($subtitle)
            <p class="sub">{{ $subtitle }}</p>
        @endisset
    </div>
    @isset($actions)
        <div class="actions">{!! $actions !!}</div>
    @endisset
</div>
