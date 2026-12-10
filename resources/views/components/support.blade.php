@props(['compact' => false])
{{-- "Support my journey": a plain link to Coen's Ko-fi page (Settings support_url). No Ko-fi widget or script, so no extra cookies.
     compact = small button (footer); otherwise a journal note (end of stories, About page). Nothing when no link is set. --}}
@php($url = \App\Support\Settings::get('support_url'))
@if ($url)
    @if ($compact)
        <a href="{{ $url }}" target="_blank" rel="noopener" {{ $attributes->class('btn-primary px-4 py-2 text-sm') }}>
            <x-icons.coffee class="size-4" /> {{ __('site.support.button') }}
        </a>
    @else
        <aside {{ $attributes->class('relative rounded-2xl bg-sand-100 p-6 ring-1 ring-sand-100 sm:p-8') }} data-reveal style="--tilt: -0.6deg">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <span class="grid size-16 shrink-0 -rotate-6 place-items-center rounded-full bg-white text-bark-700 shadow-sm" aria-hidden="true"><x-icons.coffee class="size-8" /></span>
                <div class="flex-1">
                    <h2 class="font-display text-2xl font-bold text-forest-900">{{ __('site.support.title') }}</h2>
                    <p class="mt-1 text-forest-800">{{ __('site.support.text') }}</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap items-center gap-4 sm:pl-21">
                <a href="{{ $url }}" target="_blank" rel="noopener" class="btn-primary"><x-icons.coffee class="size-5" /> {{ __('site.support.button') }}</a>
                <span class="-rotate-3 font-hand text-2xl text-bark-700">{{ __('site.support.hand') }}</span>
            </div>
        </aside>
    @endif
@endif
