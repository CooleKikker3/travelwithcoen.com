<x-layouts.app :edit="admin_url(\App\Filament\Resources\GalleryItems\GalleryItemResource::class)" :title="__('site.media.title')" :description="__('site.meta.gallery')" :noindex="$items->total() === 0">
    <x-page-header :title="__('site.media.title')" :lead="__('site.media.lead')" />

    <div class="container-page mt-12">
        @if ($items->isEmpty())
            <p class="rounded-2xl border border-dashed border-sage-200 p-8 text-center text-moss-600">{{ __('site.media.empty') }}</p>
        @else
            <x-gallery-wall :items="$items" :next="$items->nextPageUrl()" />
        @endif
    </div>
</x-layouts.app>
