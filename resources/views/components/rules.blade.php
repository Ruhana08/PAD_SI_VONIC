@props(['model'])
@php
  $rules = [
    'Minimal 8 karakter'         => "({$model}).length >= 8",
    'Huruf besar (A-Z)'          => "/[A-Z]/.test({$model})",
    'Huruf kecil (a-z)'          => "/[a-z]/.test({$model})",
    'Angka (0-9)'                => "/[0-9]/.test({$model})",
    'Karakter spesial (!@#$%)'   => "/[^A-Za-z0-9]/.test({$model})",
  ];
@endphp
<ul x-show="{{ $model }}" x-cloak class="mt-1.5 space-y-0.5 text-xs">
  @foreach ($rules as $label => $test)
    <li :class="{{ $test }} ? 'text-success' : 'text-danger'" class="flex items-center gap-1.5">
      <span x-text="{{ $test }} ? '✓' : '✗'"></span> {{ $label }}
    </li>
  @endforeach
</ul>