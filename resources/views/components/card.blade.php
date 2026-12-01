@props([
  'variant' => 'panel', // 'panel' | 'sub' | 'choice' | 'hero' (+ alias lama)
  'active'  => false,
])

@php
  $classes = match($variant) {
    'hero', 'hero-faq' => 'card-hero p-6',
    'sub', 'stat', 'info-box' => 'card-sub p-3.5',
    'choice', 'stepper' => 'card-choice p-4' . ($active ? ' is-active' : ''),
    'hero-polling' => 'card-panel p-8 sm:p-9',
    'empty' => 'card-panel p-8 sm:p-12',
    default => 'card-panel p-6',
  };
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 ' . $classes]) }}>
  {{ $slot }}
</div>
