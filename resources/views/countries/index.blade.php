@php
    $km = fn (float $value) => __('site.stats.km', ['km' => \Illuminate\Support\Number::format($value, maxPrecision: 0, locale: app()->getLocale())]);
@endphp
<x-layouts.app :edit="admin_url(\App\Filament\Resources\Countries\CountryResource::class)" :title="__('site.journey.title')" :description="__('site.meta.journey')">
    <x-page-header :title="__('site.journey.title')" :lead="__('site.journey.lead')">
        <dl class="mt-8 grid grid-cols-2 gap-3 sm:flex sm:flex-wrap">
            @foreach ([
                [__('site.stats.countries'), $countries->count()],
                [__('site.statistics.countries'), $totals['countries']],
                [__('site.stats.planned'), $km($totals['planned'])],
                [__('site.stats.walked'), $km($totals['actual'])],
            ] as [$label, $value])
                <div class="rounded-2xl bg-forest-700/70 px-4 py-3">
                    <dt class="text-xs font-semibold tracking-wide text-fern-300 uppercase">{{ $label }}</dt>
                    <dd class="font-display text-xl text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-page-header>

    {{-- Map and route side by side. On computers the list of stops has the height of the map and its own scrollbar (opens at the current country); on phones it is a normal list under the map (no scroll box inside the page). No cards: one route line with stops. --}}
    <section class="container-page mt-10 grid gap-10 lg:grid-cols-[1.6fr_1fr] lg:items-start">
        <div>
            <h2 class="sr-only">{{ __('site.journey.overview') }}</h2>
            <x-route-map :geojson="$overview" start-home class="h-[24rem] sm:h-[30rem] lg:h-[36rem]" />
            <p class="mt-3 text-sm text-moss-600">{{ __('site.map.planned_note') }}</p>
            <x-delay-note class="mt-1 text-moss-600" />
        </div>

        <div class="lg:flex lg:h-[36rem] lg:flex-col">
            <h2 class="text-3xl font-semibold">{{ __('site.journey.timeline') }}</h2>

            <div class="mt-6 lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:pr-2 lg:pl-3 [scrollbar-color:var(--color-moss-400)_transparent] [scrollbar-width:thin]" data-scroll-current>
            <ol class="relative border-l-2 border-dashed border-moss-400">
                {{-- First stop: the preparation (one link to all preparation stories, no list of titles). --}}
                <li class="group relative">
                    <span class="absolute top-5 -left-[9px] size-4 rounded-full border-4 border-mist-50 bg-olive-500" aria-hidden="true"></span>
                    <a href="{{ stories_url('preparation') }}" class="flex items-center gap-3 rounded-xl py-3 pr-2 pl-6 transition hover:bg-sage-100/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-moss-500">
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-xl font-semibold transition group-hover:text-moss-600">{{ __('site.preparation.title') }}</span>
                            <span class="text-sm text-moss-600">{{ trans_choice('site.journey.stories', $preparationCount) }}</span>
                        </span>
                        <span class="text-moss-600 transition duration-300 group-hover:translate-x-1" aria-hidden="true"><x-icons.arrow /></span>
                    </a>
                </li>

                @forelse ($countries as $country)
                    @php(['planned' => $planned, 'actual' => $actual] = $distances[$country->id])
                    @php($status = $country->status)
                    <li class="group relative" @if ($status === \App\Enums\CountryStatus::Current) data-current @endif>
                        <span @class([
                            'absolute top-5 -left-[9px] size-4 rounded-full border-4 border-mist-50',
                            'bg-fern-400 ring-4 ring-fern-300/40' => $status === \App\Enums\CountryStatus::Current,
                            'bg-moss-500' => $status === \App\Enums\CountryStatus::Visited,
                            'bg-sage-200' => in_array($status, [\App\Enums\CountryStatus::Tentative, \App\Enums\CountryStatus::Skipped], true),
                        ]) aria-hidden="true"></span>
                        <a href="{{ $country->url() }}" class="flex items-start gap-3 rounded-xl py-3 pr-2 pl-6 transition hover:bg-sage-100/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-moss-500">
                            <x-flag :country="$country" class="mt-1 shrink-0 text-2xl" />
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-baseline gap-x-3">
                                    <span class="font-display text-xl font-semibold transition group-hover:text-moss-600">{{ $country->translate('name') }}</span>
                                    <span class="text-xs font-semibold tracking-wide text-moss-600 uppercase">{{ $country->statusLabel() }}</span>
                                </span>
                                @if ($intro = $country->translate('intro'))
                                    <span class="mt-0.5 line-clamp-2 block text-sm text-forest-700">{{ $intro }}</span>
                                @endif
                                <span class="mt-1 flex flex-wrap gap-x-4 text-sm text-moss-600">
                                    @if ($planned > 0)<span>{{ __('site.stats.planned') }}: <b class="text-forest-800">{{ $km($planned) }}</b></span>@endif
                                    @if ($actual > 0)<span>{{ __('site.stats.walked') }}: <b class="text-forest-800">{{ $km($actual) }}</b></span>@endif
                                    @if ($country->articles_count)<span>{{ trans_choice('site.journey.stories', $country->articles_count) }}</span>@endif
                                </span>
                                @if ($planned > 0 && $actual > 0)
                                    <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-sage-200" aria-hidden="true"><span class="block h-full rounded-full bg-moss-500" style="width: {{ min(100, round($actual / $planned * 100)) }}%"></span></span>
                                @endif
                            </span>
                            <span class="mt-1 text-moss-600 transition duration-300 group-hover:translate-x-1" aria-hidden="true"><x-icons.arrow /></span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 pl-6 text-moss-600">{{ __('site.journey.empty') }}</li>
                @endforelse
            </ol>
            </div>
        </div>
    </section>

    {{-- Day by day: the latest visible journey days. --}}
    <x-day-log :days="$days" class="mt-20" />

    {{-- The latest stories; all stories have their own page. --}}
    @if ($latest->isNotEmpty())
        <section class="container-page mt-20">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                <h2 class="text-4xl font-extrabold sm:text-5xl">{{ __('site.journey.stories_title') }}</h2>
                <a href="{{ stories_url() }}" class="btn-outline">{{ __('site.journey.all_stories') }} <x-icons.arrow /></a>
            </div>
            @if ($latest->count() === 1)
                {{-- Only one story: one wide card instead of a lonely small one. --}}
                <div class="mx-auto mt-10 max-w-5xl">
                    <x-article-card :article="$latest->first()" featured />
                </div>
            @else
                <div class="mt-10 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($latest as $article)
                        <x-article-card :article="$article" :index="$loop->index" />
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</x-layouts.app>
