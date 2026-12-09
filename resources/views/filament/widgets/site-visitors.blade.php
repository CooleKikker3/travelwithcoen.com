<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-users" heading="Bezoekers · eigen teller" description="Telt álle bezoekers, zonder cookies en zonder persoonsgegevens: volledig, maar met weinig details. Bots en jijzelf (ingelogd) tellen niet mee.">
        <div class="mb-4 rounded-lg bg-gray-50 p-3 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300">
            Meer details (land, hoe lang mensen lezen, welke stad, terugkerende bezoekers) staan in
            <a href="https://analytics.google.com/" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">Google Analytics</a>.
            Google ziet alleen bezoekers die de cookies accepteren, dus daar zijn de aantallen lager: vergelijk de getallen niet één op één.
        </div>

        @php($total = max(1, $devices->sum()))
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([['Vandaag', $today], ['Laatste 7 dagen', $week], ['Laatste 30 dagen', $month]] as [$label, $n])
                <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                    <div class="text-xs text-gray-500">{{ $label }}</div>
                    <div class="text-2xl font-bold">{{ number_format($n['visits'], 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-500">bezoeken · {{ number_format($n['views'], 0, ',', '.') }} pagina's</div>
                </div>
            @endforeach
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <div class="text-xs text-gray-500">Telefoon / computer (30 d)</div>
                <div class="text-2xl font-bold">{{ round(($devices['mobile'] ?? 0) / $total * 100) }}%</div>
                <div class="text-xs text-gray-500">op een telefoon</div>
            </div>
        </div>

        <div class="mt-5 flex h-28 items-end gap-1" title="Bezoeken per dag, laatste 14 dagen">
            @foreach ($days as $day)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-[10px] text-gray-500">{{ $day['visits'] ?: '' }}</span>
                    <div class="w-full rounded-t bg-primary-500" style="height: {{ max(2, round($day['visits'] / $max * 80)) }}px"></div>
                    <span class="text-[10px] text-gray-500">{{ $day['date']->format('j') }}</span>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            <div>
                <h3 class="mb-2 text-sm font-semibold">Meest bekeken pagina's (30 dagen)</h3>
                <table class="w-full text-sm">
                    @forelse ($pages as $page)
                        <tr class="border-t border-gray-100 dark:border-white/5"><td class="truncate py-1 pr-2"><a href="{{ url($page->path) }}" target="_blank" class="hover:underline">{{ $page->path }}</a></td><td class="py-1 text-right tabular-nums">{{ $page->views }}</td></tr>
                    @empty
                        <tr><td class="text-gray-500">Nog niets geteld.</td></tr>
                    @endforelse
                </table>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-semibold">Waar bezoekers vandaan komen (30 dagen)</h3>
                <table class="w-full text-sm">
                    @forelse ($sources as $source)
                        <tr class="border-t border-gray-100 dark:border-white/5"><td class="py-1">{{ \App\Support\SiteVisits::SOURCES[$source->source] ?? $source->source }}</td><td class="py-1 text-right tabular-nums">{{ $source->visits }}</td></tr>
                    @empty
                        <tr><td class="text-gray-500">Nog niets geteld.</td></tr>
                    @endforelse
                </table>
                <p class="mt-2 text-xs text-gray-500">"Direct": getypt, een bladwijzer, of een app die niet zegt waar de link stond (zoals WhatsApp).</p>
            </div>
        </div>
        @if ($family->isNotEmpty())
            <div class="mt-6">
                <h3 class="mb-2 text-sm font-semibold">Familie (ingelogd)</h3>
                <table class="w-full text-sm">
                    @foreach ($family as $member)
                        <tr class="border-t border-gray-100 dark:border-white/5"><td class="py-1">{{ $member->name }}</td><td class="py-1 text-right tabular-nums">{{ $member->site_visits }}× langs geweest</td><td class="py-1 pl-4 text-right text-gray-500">{{ $member->last_visit_at ? 'laatst '.$member->last_visit_at->diffForHumans() : 'nog nooit' }}</td></tr>
                    @endforeach
                </table>
                <p class="mt-2 text-xs text-gray-500">Telt alleen bezoeken waarbij iemand is ingelogd (vanaf 9 december 2026).</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
