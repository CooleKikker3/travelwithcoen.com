<x-layouts.app :edit="admin_url(\App\Filament\Resources\Articles\ArticleResource::class)" :title="__('site.journey.stories_title')" :description="__('site.meta.stories')">
    <x-page-header :title="__('site.journey.stories_title')" :lead="__('site.stories.lead')" />

    <section class="container-page mt-12">
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('site.journey.stories_title') }}">
            @php
                $chip = fn (bool $active) => $active ? 'bg-forest-800 text-white' : 'bg-sage-100 text-forest-700 hover:bg-sage-200';
            @endphp
            <a href="{{ stories_url() }}" class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $chip(! $type && ! $tag) }}">{{ __('site.articles.all_tags') }}</a>
            @foreach (\App\Enums\ArticleType::cases() as $case)
                <a href="{{ stories_url($case->value) }}" class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $chip($type === $case && ! $tag) }}">{{ $case->getLabel() }}</a>
            @endforeach
        </nav>

        @if ($articles->isEmpty())
            <p class="mt-8 rounded-2xl border border-dashed border-sage-200 p-8 text-center text-moss-600">{{ __('site.articles.empty') }}</p>
        @else
            {{-- The newest story as one wide card, the rest in the grid below it. --}}
            @php($featured = $articles->onFirstPage() ? $articles->first() : null)
            @if ($featured)
                <div class="mt-10">
                    <x-article-card :article="$featured" featured />
                </div>
            @endif
            @if ($articles->count() > ($featured ? 1 : 0))
                <div class="mt-12 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles->skip($featured ? 1 : 0) as $article)
                        <x-article-card :article="$article" :index="$loop->index" />
                    @endforeach
                </div>
            @endif
            <div class="mt-10">{{ $articles->links() }}</div>
        @endif
    </section>
</x-layouts.app>