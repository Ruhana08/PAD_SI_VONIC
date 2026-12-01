@props([
  'variant' => 'primary',
  'size'    => 'md',
  'href'    => null,
])

@php
  $variants = [
    'primary'   => 'btn-primary',
    'secondary' => 'btn-secondary',
    'danger'    => 'btn-danger',
    'gradient'  => 'btn-gradient',
  ];

  $sizes = [
    'sm' => 'px-4 py-2 text-xs',
    'md' => 'px-5 py-2.5 text-sm',
    'lg' => 'px-6 py-3 text-base',
  ];

  $classes = ($sizes[$size] ?? $sizes['md']) . ' '
           . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
  <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
  </a>
@else
  <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
    {{ $slot }}
  </button>
@endif
