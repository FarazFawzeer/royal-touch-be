{{--
    Icon action button for list tables, with a tooltip.
    Link:   @include('partials.act', ['do' => 'view', 'href' => $url])
    Form:   @include('partials.act', ['do' => 'delete', 'action' => $url, 'method' => 'DELETE', 'confirm' => 'Delete this?'])
    Optional: 'title' to override the tooltip, 'blank' => true to open in a new tab.
--}}
@php
    $kinds = [
        'view'    => ['solar:eye-outline', 'View', ''],
        'edit'    => ['solar:pen-new-square-outline', 'Edit', ''],
        'print'   => ['solar:printer-minimalistic-outline', 'Print', ''],
        'pdf'     => ['solar:download-minimalistic-outline', 'Download PDF', ''],
        'adjust'  => ['solar:tuning-2-outline', 'Adjust stock', ''],
        'buy'     => ['solar:bag-4-outline', 'Buy more', ''],
        'writeoff'=> ['solar:minus-circle-outline', 'Write off', 'warn'],
        'void'    => ['solar:close-circle-outline', 'Void', 'danger'],
        'off'     => ['solar:power-outline', 'Switch off login', 'danger'],
        'delete'  => ['solar:trash-bin-minimalistic-outline', 'Delete', 'danger'],
    ];
    [$icon, $label, $tone] = $kinds[$do];
    $label = $title ?? $label;
    $cls = 'rt-act'.($tone ? ' rt-act-'.$tone : '');
@endphp
@isset($action)
    <form method="POST" action="{{ $action }}" class="d-inline" @isset($confirm) data-confirm="{{ $confirm }}" @endisset>
        @csrf
        @if (($method ?? 'POST') !== 'POST') @method($method) @endif
        <button type="submit" class="{{ $cls }}" data-bs-toggle="tooltip" data-bs-title="{{ $label }}" aria-label="{{ $label }}"><iconify-icon icon="{{ $icon }}"></iconify-icon></button>
    </form>
@else
    <a href="{{ $href }}" class="{{ $cls }}" @if ($blank ?? false) target="_blank" @endif data-bs-toggle="tooltip" data-bs-title="{{ $label }}" aria-label="{{ $label }}"><iconify-icon icon="{{ $icon }}"></iconify-icon></a>
@endisset
