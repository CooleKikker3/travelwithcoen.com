@php
    $km = fn (float $value) => __('site.stats.km', ['km' => \Illuminate\Support\Number::format($value, maxPrecision: 0, locale: app()->getLocale())]);
    // Search description: the intro, else built from the data (status and planned kilometres).
    $status = \Illuminate\Support\Str::lcfirst($country->statusLabel()).($distances['planned'] > 0 ? ', '.$km($distances['planned']).' '.\Illuminate\Support\Str::lcfirst(__('site.stats.planned')) : '');
    $description = meta_text($country->translate('intro')) ?? __('site.meta.country', ['country' => $country->translate('name'), 'status' => $status]);
    $breadcrumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('site.nav.home'), 'item' => lroute('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('site.journey.title'), 'item' => lroute('journey')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $country->translate('name'), 'item' => $country->url()],
    ]];
@endphp
<x-layouts.app :edit="admin_url(\App\Filament\Resources\Countries\CountryResource::class, $country)" :title="$country->translate('name')" :description="$description" :alternates="$alternates" :noindex="$country->hasNoContent()" :json-ld="[$breadcrumbs ?? null]">
    <x-page-header :country="$country" :title="$country->translate('name')" :lead="$country->translate('intro')">
        <div class="mt-6 flex flex-wrap items-center gap-3">
            <span class="badge">{{ $country->statusLabel() }}</span>
            <span class="text-sm text-sage-200">{{ __('site.stats.planned') }}: <strong class="text-white">{{ $km($distances['planned']) }}</strong></span>
            <span class="text-sm text-sage-200">{{ __('site.stats.walked') }}: <strong class="text-white">{{ $km($distances['actual']) }}</strong></span>
        </div>
    </x-page-header>

    <section class="container-page mt-10">
        <x-route-map :geojson="$map" :track-country="$country->id" :start-home="$country->iso_code === 'NL'" class="h-[26rem] sm:h-[32rem]" />
        <p class="mt-3 text-sm text-moss-600">{{ __('site.map.planned_note') }}</p>
        <x-delay-note class="mt-1 text-moss-600" />
    </section>

    {{-- The plan per route piece (route planner), with its story. --}}
    @php
        $pieces = $pieces->filter(fn ($route) => $route->translate('title') || $route->translate('description') || $route->translate('description', 'nl'));
    @endphp
    @if ($pieces->isNotEmpty())
        <section class="container-page mt-14">
            <h2 class="text-3xl font-bold" data-reveal>{{ __('site.map.pieces_title') }}</h2>
            <ol class="mt-6 grid gap-5 md:grid-cols-2">
                @foreach ($pieces as $piece)
                    <li class="cursor-pointer rounded-2xl bg-white p-6 shadow-sm ring-1 ring-sage-200 transition hover:ring-2 hover:ring-olive-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-moss-500" tabindex="0" data-route-piece="{{ $piece->id }}" data-reveal style="--i: {{ $loop->index }}">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="text-xl font-bold">{{ $piece->translate('title') ?? $piece->translate('title', 'nl') }}</h3>
                            <span class="badge">{{ __('site.stats.km', ['km' => \Illuminate\Support\Number::format($piece->distance_km ?? 0, maxPrecision: 0, locale: app()->getLocale())]) }}</span>
                        </div>
                        @if ($story = $piece->translate('description') ?? $piece->translate('description', 'nl'))
                            <div class="mt-3 space-y-3 text-forest-700">
                                @foreach (preg_split('/\R\s*\R/', trim($story)) as $paragraph)
                                    <p>{!! nl2br(e($paragraph)) !!}</p>
                                @endforeach
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($stats['days'])
        <dl class="container-page mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat :label="__('site.statistics.days')" :value="$stats['days']" :hint="$stats['first_day']->translatedFormat('j M').' – '.$stats['last_day']->translatedFormat('j M Y')" />
            <x-stat :label="__('site.statistics.walking_days')" :value="$stats['walking_days']" />
            <x-stat :label="__('site.statistics.rest_days')" :value="$stats['rest_days']" />
            <x-stat :label="__('site.statistics.average')" :value="$km($stats['average_km'] ?? 0)" />
            <x-stat :label="__('site.statistics.hours')" :value="round($stats['walking_hours'])" />
        </dl>
    @endif

    <div class="container-page mt-12 max-w-4xl">
        <h2 class="text-2xl font-semibold">{{ __('site.country.story') }}</h2>
        @if ($story = $country->translate('story'))
            <div class="prose prose-lg mt-4 max-w-none prose-headings:font-display">{!! $story !!}</div>
        @else
            <p class="mt-4 text-moss-600">{{ __('site.country.no_story') }}</p>
        @endif
    </div>

    @if ($articles->isNotEmpty())
        <section class="container-page mt-14">
            <h2 class="text-2xl font-semibold">{{ __('site.country.articles', ['country' => $country->translate('name')]) }}</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <x-article-card :article="$article" :index="$loop->index" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($gallery->isNotEmpty())
        <section class="container-page mt-14">
            <h2 class="mb-6 text-2xl font-semibold">{{ __('site.media.title') }}</h2>
            <x-gallery-wall :items="$gallery" />
        </section>
    @endif

    <div class="container-page mt-12">
        <a href="{{ lroute('journey') }}" class="font-semibold text-moss-600 hover:text-forest-700"><x-icons.arrow left /> {{ __('site.country.back') }}</a>
    </div>
</x-layouts.app>
