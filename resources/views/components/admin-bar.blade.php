@props(['edit' => null])
{{-- Small black bar for admins on the public site: jump into the CMS. Dutch only, like the CMS itself. --}}
@if (auth()->user()?->isAdmin())
    <nav class="admin-bar fixed inset-x-0 top-0 z-[1200] flex h-9 items-center gap-1 overflow-x-auto bg-black px-3 text-sm whitespace-nowrap text-white/80 sm:gap-2 sm:px-5" aria-label="Beheer">
        <a href="{{ url('/admin') }}" class="rounded px-2 py-1 font-bold text-white hover:bg-white/15">Beheer</a>
        <span class="text-white/30" aria-hidden="true">|</span>
        @if ($edit)
            <a href="{{ $edit }}" class="flex items-center gap-1.5 rounded bg-white/10 px-2 py-1 font-semibold text-white hover:bg-white/20">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/></svg>
                Pagina aanpassen
            </a>
        @endif
        <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}" class="rounded px-2 py-1 hover:bg-white/15 hover:text-white">+ Nieuw verhaal</a>
        <a href="{{ \App\Filament\Pages\SiteTexts::getUrl() }}" class="rounded px-2 py-1 hover:bg-white/15 hover:text-white">Website-teksten</a>
        <a href="{{ \App\Filament\Pages\Settings::getUrl() }}" class="rounded px-2 py-1 hover:bg-white/15 hover:text-white">Instellingen</a>
    </nav>
@endif
