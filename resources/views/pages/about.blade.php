@php
    $photo = ($path = \App\Support\Settings::get('about_image')) ? \App\Support\MediaStorage::url($path) : null;
@endphp
<x-layouts.app :edit="admin_url(\App\Filament\Pages\SiteTexts::class)" :title="__('site.about.title')" :description="__('site.meta.about')" :image="$photo">
    <x-page-header :title="__('site.about.title')" :lead="__('site.about.lead')" />

    <x-journey-facts class="container-page mt-12" />

    <div class="container-page mt-14 grid items-start gap-12 lg:grid-cols-[1fr_22rem]">
        <div>
            <div class="prose prose-lg max-w-none prose-headings:font-display prose-p:text-forest-800">
                @foreach (preg_split('/\R\s*\R/', trim(__('site.about.body', ['departure' => __('site.departure')]))) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
            <p class="mt-8 rounded-2xl bg-sand-100 p-5 text-sm text-bark-700">{{ __('site.about.uncertain') }}</p>
            @if (\App\Models\Faq::public()->exists())
                {{-- To the FAQ: a note with a question mark, like the rest of the journal. --}}
                <a href="{{ lroute('faq') }}" class="group mt-8 flex items-center gap-4 rounded-2xl bg-white p-5 shadow-lg shadow-forest-900/5 ring-1 ring-sage-200 transition hover:-rotate-1 hover:ring-olive-300" data-reveal>
                    <span class="grid size-12 shrink-0 -rotate-6 place-items-center rounded-full bg-fern-300 font-display text-2xl font-extrabold text-forest-950 transition group-hover:rotate-6" aria-hidden="true">?</span>
                    <span class="flex-1">
                        <span class="block font-display text-xl font-bold text-forest-900">{{ __('site.about.faq_title') }}</span>
                        <span class="block text-forest-800">{{ __('site.about.faq_text') }}</span>
                    </span>
                    <x-icons.arrow class="shrink-0 text-moss-600 transition group-hover:translate-x-1" />
                </a>
            @endif
            @if (\App\Support\Settings::socialLinks())
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <p class="-rotate-2 font-hand text-3xl text-moss-600">{{ __('site.social.title') }}</p>
                    <x-social-links class="text-forest-800" />
                </div>
            @endif
            <x-support class="mt-10" />
        </div>
        @if ($photo)
            {{-- A polaroid stuck in the journal. --}}
            <figure class="polaroid mx-auto max-w-sm rounded-md bg-white p-3 pb-10 shadow-xl ring-1 ring-sage-200/70 lg:sticky lg:top-28" style="--tilt: 2deg" data-reveal>
                <img src="{{ $photo }}" alt="{{ __('site.about.hand') }}" class="aspect-[4/5] w-full rounded-sm object-cover" loading="lazy">
                <figcaption class="mt-4 text-center font-hand text-2xl text-forest-800">{{ __('site.about.hand') }}</figcaption>
            </figure>
        @endif
    </div>
</x-layouts.app>