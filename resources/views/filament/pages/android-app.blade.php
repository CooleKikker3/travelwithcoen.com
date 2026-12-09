<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Downloaden</x-slot>
        @if ($url = $this->downloadUrl())
            <div class="flex flex-wrap items-center gap-4">
                <x-filament::button tag="a" :href="$url" icon="heroicon-o-arrow-down-tray" size="lg">
                    Download de app (versie {{ \App\Support\Settings::get('app_version') }})
                </x-filament::button>
                @if ($notes = \App\Support\Settings::get('app_notes'))
                    <p class="text-sm text-gray-500">Nieuw: {{ $notes }}</p>
                @endif
            </div>
            <ol class="mt-4 list-decimal space-y-1 pl-5 text-sm text-gray-600 dark:text-gray-300">
                <li>Open deze pagina op je Android-telefoon en tik op de knop.</li>
                <li>Open het gedownloade bestand. Vraagt Android of je apps uit deze bron wilt toestaan: kies <strong>Toestaan</strong> (eenmalig).</li>
                <li>Log in met je e-mailadres en wachtwoord van dit beheer. Daarna werkt de app ook zonder signaal.</li>
                <li>Updates: de app meldt zelf als er een nieuwe versie is. Tik op <strong>Bijwerken</strong> en installeer hem over de oude heen; je gegevens blijven staan.</li>
            </ol>
        @else
            <p class="text-sm text-gray-500">Er is nog geen versie geüpload.</p>
        @endif
    </x-filament::section>

    <form wire:submit="release" class="space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit" color="gray">Versie publiceren</x-filament::button>
    </form>

    <x-filament::section>
        <x-slot name="heading">Ingelogde telefoons</x-slot>
        @forelse ($this->phones() as $phone)
            <div class="flex items-center justify-between gap-4 border-t border-gray-100 py-2 first:border-0 dark:border-white/10">
                <div>
                    <p class="font-medium">{{ $phone->name }} <span class="text-gray-500">· {{ $phone->user?->name }}</span></p>
                    <p class="text-sm text-gray-500">Laatst gezien: {{ $phone->last_used_at?->diffForHumans() ?? 'nog niet' }}</p>
                </div>
                <x-filament::button color="danger" size="sm" outlined wire:click="signOut({{ $phone->id }})" wire:confirm="Deze telefoon uitloggen? Wat nog niet gesynct is, blijft op de telefoon staan.">Uitloggen</x-filament::button>
            </div>
        @empty
            <p class="text-sm text-gray-500">Nog geen telefoon ingelogd.</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
