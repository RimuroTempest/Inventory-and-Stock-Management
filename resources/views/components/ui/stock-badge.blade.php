@props(['product'])

@php
    $map = [
        'out' => ['danger', 'Out of stock'],
        'critical' => ['danger', 'Critical'],
        'low' => ['sun', 'Low stock'],
        'ok' => ['mint', 'In stock'],
    ];
    [$tone, $label] = $map[$product->stockLevel()];
@endphp

<x-ui.badge :tone="$tone" dot>{{ $label }}</x-ui.badge>
