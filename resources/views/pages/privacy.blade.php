{{-- Privacy statement: the text is a website text (site.privacy.body, editable in the CMS), with "## " headings and "- " lists. --}}
@php
    // The Google Analytics part follows the setting (ask first, or measure with a notice to switch it off).
    $mode = \App\Support\Settings::get('analytics_mode') === 'notice' ? 'notice' : 'consent';
    $buttons = ['accept' => __('site.cookies.accept'), 'decline' => __('site.cookies.decline'), 'off' => __('site.cookies.off')];
    $body = __('site.privacy.body', ['analytics' => __("site.privacy.analytics_{$mode}", $buttons), 'analytics_short' => __("site.privacy.analytics_short_{$mode}")]);
    $updated = \Illuminate\Support\Carbon::parse('2026-12-09')->translatedFormat('j F Y');
@endphp
<x-layouts.app :edit="admin_url(\App\Filament\Pages\SiteTexts::class)" :title="__('site.privacy.title')" :description="__('site.meta.privacy')">
    <x-page-header :title="__('site.privacy.title')" :lead="__('site.privacy.lead')" />

    <div class="container-page mt-12 max-w-3xl">
        <div class="prose prose-lg max-w-none prose-headings:font-display prose-p:text-forest-800 prose-a:text-moss-600">
            {!! \Illuminate\Support\Str::markdown($body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
        </div>
        <p class="mt-10 text-sm text-moss-600">{{ __('site.privacy.updated', ['date' => $updated]) }}</p>
    </div>
</x-layouts.app>
