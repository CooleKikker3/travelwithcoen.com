{{-- Privacy statement: the text is a website text (site.privacy.body, editable in the CMS), with "## " headings and "- " lists. --}}
@php
    $body = __('site.privacy.body', ['accept' => __('site.cookies.accept'), 'decline' => __('site.cookies.decline')]);
    $updated = \Illuminate\Support\Carbon::parse('2026-12-09')->translatedFormat('j F Y');
@endphp
<x-layouts.app :title="__('site.privacy.title')" :description="__('site.meta.privacy')">
    <x-page-header :title="__('site.privacy.title')" :lead="__('site.privacy.lead')" />

    <div class="container-page mt-12 max-w-3xl">
        <div class="prose prose-lg max-w-none prose-headings:font-display prose-p:text-forest-800 prose-a:text-moss-600">
            {!! \Illuminate\Support\Str::markdown($body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
        </div>
        <p class="mt-10 text-sm text-moss-600">{{ __('site.privacy.updated', ['date' => $updated]) }}</p>
    </div>
</x-layouts.app>
