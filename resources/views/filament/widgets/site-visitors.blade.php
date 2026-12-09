{{-- Inline styles: the admin panel only ships Filament's own CSS, Tailwind classes from here are not compiled. --}}
@php
    $card = 'border:1px solid rgba(128,128,128,.25);border-radius:.75rem;padding:.9rem 1rem';
    $muted = 'opacity:.65;font-size:.8rem';
    $row = 'border-top:1px solid rgba(128,128,128,.15)';
    $total = max(1, $devices->sum());
@endphp
<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-users" heading="Bezoekers · eigen teller" description="Telt álle bezoekers, zonder cookies en zonder persoonsgegevens: volledig, maar met weinig details. Bots en jijzelf (ingelogd) tellen niet mee. Bezoekers = verschillende bezoekers per dag (dezelfde telefoon of computer telt één keer per dag; bij 7 en 30 dagen opgeteld per dag). Paginaweergaven = elke pagina die geopend wordt.">
        <div style="{{ $card }};margin-bottom:1.25rem;font-size:.875rem;background:rgba(128,128,128,.08)">
            Meer details (land, leestijd, stad, terugkerende bezoekers) staan in
            <a href="https://analytics.google.com/" target="_blank" rel="noopener" style="font-weight:600;text-decoration:underline">Google Analytics</a>.
            Google ziet alleen bezoekers die de cookies accepteren, dus daar zijn de aantallen lager: vergelijk de getallen niet één op één.
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.75rem">
            @foreach ([['Vandaag', $today], ['Laatste 7 dagen', $week], ['Laatste 30 dagen', $month]] as [$label, $n])
                <div style="{{ $card }}">
                    <div style="{{ $muted }}">{{ $label }}</div>
                    <div style="font-size:1.75rem;font-weight:700;line-height:1.2">{{ number_format($n['visits'], 0, ',', '.') }}</div>
                    <div style="{{ $muted }}">bezoekers · {{ number_format($n['views'], 0, ',', '.') }} paginaweergaven</div>
                </div>
            @endforeach
            <div style="{{ $card }}">
                <div style="{{ $muted }}">Op een telefoon (30 d)</div>
                <div style="font-size:1.75rem;font-weight:700;line-height:1.2">{{ round(($devices['mobile'] ?? 0) / $total * 100) }}%</div>
                <div style="{{ $muted }}">van de bezoekers</div>
            </div>
        </div>

        <div style="margin-top:1.5rem;{{ $muted }};font-weight:600">Bezoekers per dag (laatste 14 dagen)</div>
        <div style="display:flex;align-items:flex-end;gap:4px;height:120px;margin-top:.5rem">
            @foreach ($days as $day)
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:3px;height:100%">
                    <span style="font-size:10px;opacity:.7">{{ $day['visits'] ?: '' }}</span>
                    <div style="width:100%;border-radius:4px 4px 0 0;background:var(--primary-500, #4ade80);height:{{ max(2, round($day['visits'] / $max * 80)) }}px"></div>
                    <span style="font-size:10px;opacity:.6">{{ $day['date']->format('j') }}</span>
                </div>
            @endforeach
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.5rem;margin-top:1.75rem;font-size:.875rem">
            <div>
                <div style="font-weight:600;margin-bottom:.4rem">Meest bekeken pagina's (paginaweergaven, 30 dagen)</div>
                @forelse ($pages as $page)
                    <div style="display:flex;justify-content:space-between;gap:1rem;padding:.3rem 0;{{ $row }}"><a href="{{ url($page->path) }}" target="_blank" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $page->path }}</a><span>{{ $page->views }}</span></div>
                @empty
                    <div style="{{ $muted }}">Nog niets geteld.</div>
                @endforelse
            </div>
            <div>
                <div style="font-weight:600;margin-bottom:.4rem">Waar bezoekers vandaan komen (bezoekers, 30 dagen)</div>
                @forelse ($sources as $source)
                    <div style="display:flex;justify-content:space-between;padding:.3rem 0;{{ $row }}"><span>{{ \App\Support\SiteVisits::SOURCES[$source->source] ?? $source->source }}</span><span>{{ $source->visits }}</span></div>
                @empty
                    <div style="{{ $muted }}">Nog niets geteld.</div>
                @endforelse
                <div style="{{ $muted }};margin-top:.4rem">"Direct": getypt, een bladwijzer, of een app die niet zegt waar de link stond (zoals WhatsApp).</div>
            </div>
            <div>
                <div style="font-weight:600;margin-bottom:.4rem">Uit welk land (bezoekers)</div>
                <div style="display:grid;grid-template-columns:1fr auto auto;gap:0 1rem">
                    <span style="{{ $muted }}">Land</span><span style="{{ $muted }};text-align:right">Vandaag</span><span style="{{ $muted }};text-align:right">30 dagen</span>
                    @forelse ($countries as $c)
                        <span style="padding:.3rem 0;{{ $row }}">{{ \App\Support\SiteVisits::countryLabel($c->country) }}</span>
                        <span style="padding:.3rem 0;{{ $row }};text-align:right">{{ $countriesToday->firstWhere('country', $c->country)?->visits ?? 0 }}</span>
                        <span style="padding:.3rem 0;{{ $row }};text-align:right">{{ $c->visits }}</span>
                    @empty
                        <span style="{{ $muted }}">Nog niets geteld.</span><span></span><span></span>
                    @endforelse
                </div>
                <div style="{{ $muted }};margin-top:.4rem">Via Cloudflare, op basis van het IP-adres (dat wordt niet bewaard). "Onbekend": geteld vóór 14 december 2026, of Cloudflare wist het niet.</div>
            </div>
        </div>

        @if ($family->isNotEmpty())
            <div style="margin-top:1.75rem;font-size:.875rem">
                <div style="font-weight:600;margin-bottom:.4rem">Familie (ingelogd)</div>
                <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1.5fr;gap:.5rem;padding:.3rem 0;{{ $muted }};font-weight:600"><span>Naam</span><span style="text-align:right">Dagen (7 d)</span><span style="text-align:right">Dagen (30 d)</span><span style="text-align:right">Dagen totaal</span><span style="text-align:right">Laatst</span></div>
                @foreach ($family as $member)
                    <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1.5fr;gap:.5rem;padding:.3rem 0;{{ $row }}"><span>{{ $member->name }}</span><span style="text-align:right">{{ $member->week_visits }}</span><span style="text-align:right">{{ $member->month_visits }}</span><span style="text-align:right">{{ $member->site_visits }}</span><span style="text-align:right;opacity:.65">{{ $member->last_visit_at?->diffForHumans() ?? 'nog nooit' }}</span></div>
                @endforeach
                <div style="{{ $muted }};margin-top:.4rem">Aantal dagen dat iemand ingelogd langs is geweest (vanaf 9 december 2026); vaker op één dag telt als één.</div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
