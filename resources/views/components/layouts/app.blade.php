@props(['title' => null, 'description' => null, 'alternates' => null, 'switchUrls' => null, 'canonical' => null, 'solidNav' => false, 'image' => null, 'type' => 'website', 'published' => null, 'modified' => null, 'noindex' => false, 'jsonLd' => [], 'edit' => null])
@php
    $locale = app()->getLocale();
    $locales = config('travel.locales');
    $default = config('app.fallback_locale');

    // Same page in every locale. Pages with translated slugs pass their own $alternates.
    if ($alternates === null) {
        $route = request()->route();
        $name = $route?->getName() ? preg_replace('/^('.implode('|', array_keys($locales)).')\./', '', $route->getName()) : 'home';
        $params = $route ? array_intersect_key($route->parameters(), array_flip($route->parameterNames())) : [];
        $alternates = collect($locales)->mapWithKeys(fn ($label, $l) => [$l => lroute($name, $params, $l)])->all();
    }

    $canonical ??= $alternates[$locale] ?? $alternates[$default] ?? url()->current();
    $pageTitle = page_title($title);
    $description = meta_text($description) ?? meta_text(__('site.description'));

    $nav = [
        'home' => __('site.nav.home'),
        'journey' => __('site.nav.journey'),
        // Everyone: visitors see the location with the delay, family (logged in) live.
        'live' => __('site.nav.live'),
        'stories' => __('site.nav.stories'),
        'gallery' => __('site.nav.media'),
        'equipment' => __('site.nav.equipment'),
        'about' => __('site.nav.about'),
    ];
    $current = preg_replace('/^[a-z]{2}\./', '', request()->route()?->getName() ?? '');
    $isActive = fn ($name) => $current === $name || str_starts_with($current, strtok($name, '.').'.') || ($name === 'journey' && str_starts_with($current, 'countries')) || ($name === 'stories' && preg_match('/^(diary|preparation)\./', $current));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    {{ $head ?? '' }}
    <meta name="description" content="{{ $description }}">
    @if ($noindex)
        {{-- Error pages and pages without content yet: not in search results, and no canonical/alternates. --}}
        <meta name="robots" content="noindex">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        @foreach ($alternates as $l => $url)
            <link rel="alternate" hreflang="{{ $l }}" href="{{ $url }}">
        @endforeach
        @isset($alternates[$default])
            <link rel="alternate" hreflang="x-default" href="{{ $alternates[$default] }}">
        @endisset
    @endif
    <meta property="og:type" content="{{ $type }}">
    @if ($published)
        <meta property="article:published_time" content="{{ $published->toIso8601String() }}">
    @endif
    @if ($modified)
        <meta property="article:modified_time" content="{{ $modified->toIso8601String() }}">
    @endif
    <meta property="og:site_name" content="{{ __('site.name') }}">
    <meta property="og:title" content="{{ $title ?? __('site.tagline') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $noindex ? url()->current() : $canonical }}">
    <meta property="og:locale" content="{{ $locale === 'nl' ? 'nl_NL' : 'en_GB' }}">
    @php
        // Preview image when the page is shared: the page's own image, else the home photo (1600 px WebP when available).
        $shareImage = $image ?? (\App\Support\Settings::get('home_image_variants')[1600] ?? \App\Support\Settings::get('home_image'));
        $shareImage = $shareImage && ! str_starts_with($shareImage, 'http') ? \App\Support\MediaStorage::url($shareImage) : $shareImage;
    @endphp
    @if ($shareImage)
        <meta property="og:image" content="{{ $shareImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    @foreach (array_filter((array) $jsonLd) as $data)
        <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
    <meta name="theme-color" content="#142a1c">
    <link rel="icon" href="/brand/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/icon-512.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="alternate" type="application/rss+xml" title="{{ __('site.feed.title') }}" href="{{ lroute('feed') }}">
    @stack('head')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:500,700,800|caveat:600,700|nunito:400,400i,600,700,800&display=swap" rel="stylesheet">
    <script>document.documentElement.classList.add('js'); try { if (localStorage.getItem('twc-admin-bar') === 'hidden') document.documentElement.classList.add('admin-bar-hidden') } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php($analytics = auth()->user()?->isAdmin() ? null : config('services.google_analytics.id'))
@php($analyticsMode = \App\Support\Settings::get('analytics_mode') === 'notice' ? 'notice' : 'consent')
<body @class(["flex min-h-screen flex-col", "has-admin-bar" => auth()->user()?->isAdmin()]) @if ($analytics) data-analytics="{{ $analytics }}" data-analytics-mode="{{ $analyticsMode }}" @endif>
    <x-admin-bar :edit="$edit" />
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('site.skip') }}</a>

    {{-- Floating navigation: transparent over the dark top of every page, a blurred green pill once scrolled (js in app.js). --}}
    <header @class(["site-nav fixed inset-x-0 top-0 z-[1100] px-3 pt-3 text-sage-100 sm:px-5", "is-solid" => $solidNav]) data-nav>
        <div class="site-nav__bar mx-auto flex max-w-6xl items-center justify-between gap-4 rounded-full py-2 pr-2 pl-4 sm:pl-5">
            <a href="{{ lroute('home') }}" class="group flex items-center gap-2 sm:gap-3">
                <svg class="size-8 shrink-0 sm:size-10 text-fern-300 transition duration-500 group-hover:-rotate-12 group-hover:scale-110" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                    <path d="M3 28 L13 12 L19 21 L23 16 L33 28 Z" fill="currentColor" opacity=".25"/>
                    <path d="M3 28 L13 12 L19 21 L23 16 L33 28" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M6 33 C12 30, 16 31, 20 29 S29 26, 32 23" stroke="#c2c07a" stroke-width="1.6" stroke-dasharray="2 2.5" stroke-linecap="round"/>
                </svg>
                <span class="leading-none">
                    <span class="block font-display text-lg font-extrabold tracking-tight whitespace-nowrap text-white sm:text-xl">{{ __('site.name') }}</span>
                    {{-- Start and finish joined by a dotted trail that walks on hover. --}}
                    <span class="mt-1 flex items-center gap-1.5 text-[10px] font-extrabold tracking-[.2em] text-fern-300 uppercase">Lisse<span class="logo-trail" aria-hidden="true"></span>Hanoi</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
                @foreach ($nav as $name => $label)
                    <a href="{{ lroute($name) }}" @class(['nav-link', 'is-active' => $isActive($name)]) @if ($isActive($name)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <div class="flex rounded-full bg-forest-950/40 p-1 text-xs font-extrabold" role="group" aria-label="{{ __('site.language') }}">
                    @foreach ($locales as $l => $label)
                        @if ($l === $locale)
                            <span class="rounded-full bg-fern-300 px-2.5 py-1 text-forest-950" aria-current="true" title="{{ $label }}">{{ strtoupper($l) }}</span>
                        @else
                            {{-- The same page in the other language (also when it is not translated: that page shows the original with a note). --}}
                            <a href="{{ ($switchUrls[$l] ?? $alternates[$l] ?? lroute('home', [], $l)).'?lang='.$l }}" hreflang="{{ $l }}" lang="{{ $l }}" class="rounded-full px-2.5 py-1 text-sage-200 transition hover:-rotate-6 hover:text-white" title="{{ $label }}">{{ strtoupper($l) }}</a>
                        @endif
                    @endforeach
                </div>

                <details class="nav-menu lg:hidden">
                    <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-full bg-fern-300 text-forest-950 transition hover:rotate-6" aria-label="{{ __('site.menu') }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M4 7c3-2 5 2 8 0s5-2 8 0M4 12c3-2 5 2 8 0s5-2 8 0M4 17c3-2 5 2 8 0s5-2 8 0"/></svg>
                    </summary>
                    <nav class="topo absolute inset-x-3 top-full mt-2 rounded-3xl bg-forest-900/95 p-4 shadow-2xl ring-1 ring-white/10 backdrop-blur" aria-label="Main">
                        @foreach ($nav as $name => $label)
                            <a href="{{ lroute($name) }}" @class(['nav-menu__link block rounded-2xl px-4 py-2.5 font-display text-2xl font-bold', 'bg-forest-700 text-white' => $isActive($name), 'text-sage-100 hover:bg-forest-800' => ! $isActive($name)]) style="--i: {{ $loop->index }}">{{ $label }}</a>
                        @endforeach
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    {{-- Back to top: appears after scrolling down (app.js). --}}
    <a href="#main" class="to-top" data-to-top aria-label="{{ __('site.back_to_top') }}" title="{{ __('site.back_to_top') }}">
        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 17a.75.75 0 0 1-.75-.75V5.56L5.53 9.28a.75.75 0 0 1-1.06-1.06l5-5a.75.75 0 0 1 1.06 0l5 5a.75.75 0 1 1-1.06 1.06l-3.72-3.72v10.69A.75.75 0 0 1 10 17Z" clip-rule="evenodd"/></svg>
    </a>

    {{-- Footer: wavy top edge, logo with a handwritten goodbye, the menu, family login, copyright. --}}
    <footer class="topo wave-top mt-24 bg-forest-950 pt-32 text-sage-200">
        <div class="container-page grid gap-10 pb-12 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr] lg:items-center">
            <div>
                <a href="{{ lroute('home') }}" class="group inline-flex items-center gap-3">
                    <svg class="size-12 shrink-0 text-fern-300 transition duration-500 group-hover:-rotate-12" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                        <path d="M3 28 L13 12 L19 21 L23 16 L33 28 Z" fill="currentColor" opacity=".25"/>
                        <path d="M3 28 L13 12 L19 21 L23 16 L33 28" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M6 33 C12 30, 16 31, 20 29 S29 26, 32 23" stroke="#c2c07a" stroke-width="1.6" stroke-dasharray="2 2.5" stroke-linecap="round"/>
                    </svg>
                    <span class="font-display text-2xl font-extrabold text-white">{{ __('site.name') }}</span>
                </a>
                <p class="mt-3 max-w-xs">{{ __('site.footer.note') }}</p>
                <p class="mt-4 -rotate-2 font-hand text-3xl text-olive-300">{{ __('site.footer.hand') }}</p>
            </div>

            <nav aria-label="Footer">
                <ul class="grid grid-cols-2 gap-x-6 gap-y-2 font-bold">
                    @foreach ($nav + ['faq' => __('site.nav.faq')] as $name => $label)
                        <li><a href="{{ lroute($name) }}" class="inline-block transition hover:translate-x-1 hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex flex-col items-start gap-3 text-sm lg:items-end">
                <x-social-links class="text-fern-300" />
                <x-support compact />
                @auth
                    <span>{{ __('site.login.logged_in_as', ['name' => auth()->user()->name]) }}</span>
                    <form method="POST" action="{{ lroute('logout') }}">@csrf<button class="btn-ghost">{{ __('site.login.logout') }}</button></form>
                @else
                    <a href="{{ lroute('login') }}" class="btn-ghost">{{ __('site.live.family') }}</a>
                @endauth
            </div>
        </div>

        <div class="border-t border-dashed border-forest-700">
            <div class="container-page flex flex-col gap-2 py-5 text-xs sm:flex-row sm:items-center sm:justify-between">
                <p class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span>&copy; {{ now()->year > 2026 ? '2026–'.now()->year : '2026' }} {{ __('site.name') }}</span>
                    <a href="{{ route('sitemap') }}" class="underline underline-offset-2 hover:text-white">{{ __('site.footer.sitemap') }}</a>
                    <a href="{{ lroute('privacy') }}" class="underline underline-offset-2 hover:text-white">{{ __('site.privacy.title') }}</a>
                    <a href="{{ lroute('feed') }}" class="underline underline-offset-2 hover:text-white">RSS</a>
                    @if ($analytics)<button type="button" data-cookie-settings class="cursor-pointer underline underline-offset-2 hover:text-white">{{ __('site.footer.cookies') }}</button>@endif
                </p>
                <p>{{ __('site.footer.made_by') }} <a href="https://coenvink.com" target="_blank" rel="noopener" class="font-bold text-fern-300 hover:text-white">coenvink.com</a></p>
            </div>
        </div>
    </footer>

    @if ($analytics && $analyticsMode === 'notice')
        {{-- Measuring notice (setting "analytics_mode" = notice): GA loads at once; shown once for 10 seconds, with a button to switch it off ("Cookies" in the footer shows it again). --}}
        <div class="cookie-banner" data-cookie-banner hidden role="status">
            <p class="text-[.95rem] leading-[1.55rem]" data-notice-on>{{ __('site.cookies.notice') }} <a href="{{ lroute('privacy') }}" class="underline">{{ __('site.privacy.title') }}</a></p>
            <p class="text-[.95rem] leading-[1.55rem]" data-notice-off hidden>{{ __('site.cookies.notice_off_text') }}</p>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button type="button" class="btn-primary !px-5 !py-2" data-cookie-choice="ok">{{ __('site.cookies.ok') }}</button>
                <button type="button" class="btn-outline !px-5 !py-2" data-cookie-choice="no" data-notice-on>{{ __('site.cookies.off') }}</button>
                <button type="button" class="btn-outline !px-5 !py-2" data-cookie-choice="yes" data-notice-off hidden>{{ __('site.cookies.on') }}</button>
            </div>
        </div>
    @elseif ($analytics)
        {{-- Cookie notice; Google Analytics only after "yes" (app.js remembers the choice; "Cookies" in the footer asks again). --}}
        <div class="cookie-banner" data-cookie-banner hidden role="dialog" aria-labelledby="cookie-title">
            <p id="cookie-title" class="-rotate-2 font-hand text-[2rem] leading-none text-forest-900">{{ __('site.cookies.title') }}</p>
            <p class="mt-3 text-[.95rem] leading-[1.55rem]">{{ __('site.cookies.text') }}</p>
            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="button" class="btn-primary !px-5 !py-2.5" data-cookie-choice="yes">{{ __('site.cookies.accept') }}</button>
                <button type="button" class="btn-outline !px-5 !py-2" data-cookie-choice="no">{{ __('site.cookies.decline') }}</button>
            </div>
        </div>
    @endif
</body>
</html>
