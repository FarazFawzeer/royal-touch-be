@php($map = ['paid' => ['success', 'Paid'], 'partial' => ['warning', 'Part paid'], 'unpaid' => ['danger', 'Unpaid'], 'void' => ['secondary', 'Void']])
@php([$c, $l] = $map[$status] ?? ['secondary', ucfirst($status)])
<span class="badge bg-{{ $c }}-subtle text-{{ $c }}">{{ $l }}</span>
