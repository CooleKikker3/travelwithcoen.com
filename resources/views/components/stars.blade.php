@props(['rating', 'size' => 'size-5'])
{{-- 0–5 stars, partly filled for averages (4.3 = four and a bit). The number is read out for screen readers. --}}
@php($pct = max(0, min(100, $rating / 5 * 100)))
<span {{ $attributes->class('relative inline-flex shrink-0 align-middle') }} role="img" aria-label="{{ __('site.equipment.stars', ['rating' => \Illuminate\Support\Number::format($rating, maxPrecision: 1, locale: app()->getLocale())]) }}">
    <span class="flex text-sage-200">@for ($i = 0; $i < 5; $i++)<svg class="{{ $size }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.5 2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>@endfor</span>
    <span class="absolute inset-y-0 left-0 flex overflow-hidden text-amber-400" style="width: {{ $pct }}%">@for ($i = 0; $i < 5; $i++)<svg class="{{ $size }} shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.5 2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>@endfor</span>
</span>
