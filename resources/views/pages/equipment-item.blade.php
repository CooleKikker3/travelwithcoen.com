{{-- One piece of gear, laid out like an article (articles/show). --}}
@php
    $default = $item->originalLocale();
    $contentLocale = $isTranslated ? app()->getLocale() : $default;
@endphp
<x-layouts.app :edit="admin_url(\App\Filament\Resources\EquipmentItems\EquipmentItemResource::class, $item)"
    :title="$item->translate('name')"
    :description="$item->translate('excerpt')"
    :alternates="$alternates"
    :switch-urls="$switchUrls"
    :canonical="$isTranslated ? null : $item->url($default)"
    :image="$item->coverUrl() ?? $item->productUrl()"
>
    <article>
        {{-- Big photo behind the header (own cover, else the default from the settings) and the product photo whole
             as a polaroid beside the title. Either may be missing. --}}
        @php($bigCover = $item->headerImageUrl())
        @php($polaroid = $item->productUrl())
        <header class="wave-bottom relative isolate overflow-hidden bg-forest-800 text-sage-100">
            @if ($bigCover)
                <img src="{{ $bigCover }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" @if ($item->cover_image) style="object-position: {{ $item->coverPosition() }}" @endif fetchpriority="high">
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-forest-950/90 via-forest-900/60 to-forest-900/30"></div>
            @endif
            <div class="topo absolute inset-0 -z-10" aria-hidden="true"></div>
            <div @class(['container-page pt-14 pb-28 sm:pt-20 sm:pb-32', 'grid items-center gap-10 md:grid-cols-[1.2fr_1fr] lg:gap-16' => $polaroid, 'max-w-4xl' => ! $polaroid, 'min-h-[60vh] flex flex-col justify-end' => $bigCover && ! $polaroid, 'min-h-[60vh]' => $bigCover && $polaroid])>
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <a href="{{ lroute('equipment') }}" class="badge bg-forest-700 text-fern-300 hover:text-white">{{ $item->category->getLabel() }}</a>
                        @if ($item->isReplaced())<span class="badge bg-sand-100 text-bark-700">{{ __('site.equipment.replaced') }}</span>@endif
                    </div>
                    <h1 class="rise mt-4 text-4xl font-extrabold text-white drop-shadow sm:text-6xl" lang="{{ $contentLocale }}">{{ $item->translate('name') }}</h1>
                    @if ($item->brand || $item->model)
                        <p class="mt-4 text-lg text-sage-200">{{ trim($item->brand.' '.$item->model) }}</p>
                    @endif
                    @if ($average = $item->averageRating())
                        <p class="mt-4 flex flex-wrap items-center gap-2 text-sage-200"><x-stars :rating="$average" /> <span class="font-bold text-white">{{ \Illuminate\Support\Number::format($average, maxPrecision: 1, locale: app()->getLocale()) }}</span> <span class="text-sm">· {{ trans_choice('site.equipment.reviews_count', $item->reviews->count()) }}</span></p>
                    @endif
                </div>
                @if ($polaroid)
                    <figure class="polaroid rise mx-auto w-full max-w-xs rounded-md bg-white p-3 pb-4 shadow-2xl shadow-forest-950/50 sm:max-w-sm" style="--d: .15s; transform: rotate(var(--tilt))">
                        <img src="{{ $polaroid }}" alt="{{ $item->translate('name') }}" class="aspect-square w-full rounded-sm bg-white object-contain" @unless ($bigCover) fetchpriority="high" @endunless>
                    </figure>
                @endif
            </div>
        </header>

        <div class="container-page mt-10 max-w-3xl">
            @unless ($isTranslated)
                <p class="mb-8 rounded-2xl bg-sand-100 p-4 text-sm text-bark-700" role="note">{{ __('site.equipment.not_translated') }}</p>
            @endunless

            @if ($item->isReplaced())
                @php($next = $item->replacedBy?->is_public ? $item->replacedBy : null)
                <div class="mb-8 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-2xl bg-sand-100 p-4 text-bark-700" role="note">
                    <span class="font-semibold">{{ __('site.equipment.replaced_on', ['date' => $item->replaced_on->translatedFormat('j F Y')]) }}</span>
                    @if ($next)
                        <a href="{{ $next->url() }}" class="group inline-flex items-center gap-2 font-bold text-forest-800 hover:text-moss-600">
                            {{ __('site.equipment.replaced_by') }} <span class="underline decoration-olive-300 decoration-2 underline-offset-4">{{ $next->translate('name') }}</span>
                            <x-icons.arrow class="transition group-hover:translate-x-1" />
                        </a>
                    @endif
                </div>
            @endif

            @if ($excerpt = $item->translate('excerpt'))
                <p class="-rotate-1 border-l-4 border-olive-300 pl-5 font-display text-2xl text-forest-700" lang="{{ $contentLocale }}">{{ $excerpt }}</p>
            @endif

            @if ($specs = $item->specList())
                <dl class="mt-8 grid gap-x-6 gap-y-2 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-sage-200 sm:grid-cols-2" aria-label="{{ __('site.equipment.specs') }}">
                    @foreach ($specs as $spec)
                        <div class="flex justify-between gap-4 border-b border-sage-200/60 py-1.5 last:border-0 sm:[&:nth-last-child(2):nth-child(odd)]:border-0">
                            <dt class="text-moss-600">{{ $spec['label'] }}</dt>
                            <dd class="text-right font-semibold">{{ $spec['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            {{-- Body is HTML from the admin-only CMS editor. --}}
            <div class="gear-story prose prose-lg mt-8 max-w-none prose-headings:font-display prose-a:text-moss-600" lang="{{ $contentLocale }}">
                {!! $item->bodyHtml() !!}
            </div>

            {{-- Updates during the journey, newest first, with the average over all of them. --}}
            @if ($item->reviews->isNotEmpty())
                <section class="mt-14" aria-labelledby="reviews">
                    <div class="flex flex-wrap items-end gap-x-4">
                        <h2 id="reviews" class="text-3xl font-extrabold">{{ __('site.equipment.reviews_title') }}</h2>
                        <span class="-rotate-3 pb-1 font-hand text-2xl text-moss-600">{{ __('site.equipment.reviews_hand') }}</span>
                    </div>
                    <p class="mt-3 flex flex-wrap items-center gap-3 rounded-2xl bg-white px-5 py-3 ring-1 ring-sage-200">
                        <span class="font-display text-3xl font-extrabold">{{ \Illuminate\Support\Number::format($item->averageRating(), maxPrecision: 1, locale: app()->getLocale()) }}</span>
                        <x-stars :rating="$item->averageRating()" size="size-6" />
                        <span class="text-sm text-moss-600">{{ __('site.equipment.average') }} · {{ trans_choice('site.equipment.reviews_count', $item->reviews->count()) }}</span>
                    </p>
                    <ol class="relative mt-8 space-y-8 border-l-2 border-dashed border-moss-400 pl-6">
                        @foreach ($item->reviews as $review)
                            @php($reviewLocale = filled($review->translate('title', app()->getLocale(), fallback: false)) ? app()->getLocale() : 'nl')
                            <li class="relative" data-reveal style="--i: {{ min($loop->index, 6) }}">
                                <span class="absolute top-1.5 -left-[33px] size-4 rounded-full border-4 border-mist-50 bg-olive-500" aria-hidden="true"></span>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <time datetime="{{ $review->reviewed_on->toDateString() }}" class="text-sm font-semibold text-moss-600">{{ $review->reviewed_on->translatedFormat('j F Y') }}</time>
                                    <x-stars :rating="$review->rating" size="size-4" />
                                </div>
                                <h3 class="mt-1 font-display text-xl font-bold" lang="{{ $reviewLocale }}">{{ $review->translate('title') }}</h3>
                                <div @class(['mt-2 gap-5', 'sm:flex sm:items-start' => $review->photoUrl()])>
                                    @if ($body = $review->translate('body'))
                                        <p class="flex-1 whitespace-pre-line text-forest-800" lang="{{ $reviewLocale }}">{{ $body }}</p>
                                    @endif
                                    @if ($review->photoUrl())
                                        <figure class="polaroid mt-4 w-48 shrink-0 rounded-md bg-white p-2 pb-3 shadow-lg ring-1 ring-sage-200/70 sm:mt-0" style="transform: rotate(var(--tilt))">
                                            <img src="{{ $review->photoUrl() }}" alt="" class="aspect-square w-full rounded-sm object-cover" loading="lazy">
                                        </figure>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <a href="{{ lroute('equipment') }}" class="btn-outline mt-12"><x-icons.arrow left /> {{ __('site.equipment.back') }}</a>
        </div>
    </article>
</x-layouts.app>
