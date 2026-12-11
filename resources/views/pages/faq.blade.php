{{-- Frequently asked questions (CMS: "Veelgestelde vragen"): fold-open cards, with FAQPage structured data for search engines. --}}
@php
    $jsonLd = $faqs->isEmpty() ? [] : [[
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'inLanguage' => app()->getLocale(),
        'mainEntity' => $faqs->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq->translate('question'),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($faq->answerHtml(), '<p><br><ul><ol><li><a><strong><em>'))],
        ])->values()->all(),
    ]];
@endphp
<x-layouts.app :edit="admin_url(\App\Filament\Resources\Faqs\FaqResource::class)" :title="__('site.faq.title')" :description="__('site.meta.faq')" :json-ld="$jsonLd">
    <x-page-header :title="__('site.faq.title')" :lead="__('site.faq.lead')" />

    <div class="container-page mt-12">

        @if ($faqs->isEmpty())
            <p class="rounded-2xl border border-dashed border-sage-200 p-8 text-center text-moss-600">{{ __('site.faq.empty') }}</p>
        @else
            <div class="space-y-4">
                @foreach ($faqs as $faq)
                    <details id="faq-{{ $faq->id }}" class="faq group scroll-mt-28 rounded-2xl bg-white shadow-lg shadow-forest-900/5 ring-1 ring-sage-200 open:ring-olive-300" data-reveal style="--i: {{ $loop->index % 6 }}" lang="{{ filled($faq->translate('question', fallback: false)) ? app()->getLocale() : 'nl' }}">
                        <summary class="flex cursor-pointer list-none items-center gap-4 px-5 py-4 sm:px-6">
                            <span class="flex-1 font-display text-lg font-bold text-forest-900 sm:text-xl">{{ $faq->translate('question') }}</span>
                            <span class="faq__toggle grid size-8 shrink-0 place-items-center rounded-full bg-sage-100 text-forest-800" aria-hidden="true">
                                <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
                            </span>
                        </summary>
                        <div class="prose max-w-none px-5 pb-5 prose-headings:font-display prose-a:text-moss-600 prose-img:rounded-xl sm:px-6">
                            {!! $faq->answerHtml() !!}
                        </div>
                    </details>
                @endforeach
            </div>
        @endif

        <div class="mt-12 flex flex-wrap items-center gap-4 rounded-2xl bg-sand-100 px-5 py-4">
            <p class="flex-1 text-forest-800">{{ __('site.faq.more') }}</p>
            <x-social-links class="text-forest-800" />
        </div>
    </div>
</x-layouts.app>
