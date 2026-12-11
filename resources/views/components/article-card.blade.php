@props(['article', 'index' => 0, 'featured' => false])
{{-- featured: one wide card (photo beside the text), for when there is only one story to show. --}}
<article @class(['polaroid group flex flex-col rounded-md bg-white p-3 pb-4 shadow-md ring-1 ring-sage-200/70 focus-within:ring-2 focus-within:ring-moss-500', 'md:flex-row md:gap-4 md:pb-3' => $featured]) data-reveal style="--i: {{ $index ?? 0 }}">
    <div @class(['aspect-[4/3] overflow-hidden rounded-sm bg-sage-100', 'md:w-3/5 md:shrink-0' => $featured])>
        @if ($article->coverUrl())
            <img src="{{ $article->coverUrl() }}" alt="" loading="lazy" style="object-position: {{ $article->coverPosition() }}" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="topo size-full bg-forest-700"></div>
        @endif
    </div>
    <div @class(['flex flex-1 flex-col gap-2 px-2 pt-4', 'md:justify-center md:gap-3 md:py-4 md:pr-4' => $featured])>
        <div class="flex flex-wrap items-center gap-2 text-xs text-moss-600">
            <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->translatedFormat('j F Y') }}</time>
            @foreach (array_slice($article->tags ?? [], 0, 3) as $tag)
                <span class="badge">#{{ $tag }}</span>
            @endforeach
            @if ($article->country)
                <span class="badge"><x-flag :country="$article->country" /> {{ $article->country->translate('name') }}</span>
            @endif
            @unless ($article->isTranslated(app()->getLocale()))
                <span class="badge bg-sand-100 text-bark-700">EN</span>
            @endunless
        </div>
        <h3 @class(['font-semibold text-forest-900', 'text-xl' => ! $featured, 'text-2xl sm:text-3xl' => $featured])>
            {{-- The link covers the whole card. --}}
            <a href="{{ $article->url() }}" class="transition group-hover:text-moss-600 focus:outline-none after:absolute after:inset-0 after:z-[3] after:rounded-md">{{ $article->translate('title') }}</a>
        </h3>
        @if ($excerpt = $article->translate('excerpt'))
            <p @class(['text-forest-700', 'text-lg' => $featured])>{{ $excerpt }}</p>
        @endif
        @if ($featured)
            <span class="mt-1 inline-flex items-center gap-1 font-semibold text-moss-600 transition-all group-hover:gap-2">{{ __('site.articles.read_more') }} <x-icons.arrow /></span>
        @endif
    </div>
</article>
