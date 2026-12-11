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
        <button type="button" class="ml-auto grid size-7 shrink-0 place-items-center rounded hover:bg-white/15 hover:text-white" data-admin-bar-toggle title="Balk verbergen" aria-label="Beheerbalk verbergen">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.6A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3 3.8M6.6 6.6A16 16 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 4.4-1.1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
        </button>
    </nav>
    {{-- Shown instead of the bar when it is hidden (choice kept in localStorage, applied in the <head> before the page is drawn). --}}
    <button type="button" class="admin-bar-show fixed top-1 right-1 z-[1200] size-7 place-items-center rounded-full bg-black/60 text-white/80 hover:bg-black hover:text-white" data-admin-bar-toggle title="Beheerbalk tonen" aria-label="Beheerbalk tonen">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
    </button>
@endif
