@php
    use App\Models\JourneyDay;
    use App\Support\Settings;
    use App\Support\TrackingPrivacy;
    use Illuminate\Support\Carbon;

    // Counting down to the departure moment (Settings), until the first journey day is visible to the viewer:
    // then x-journey-status takes over. After departure, visitors wait for the tracking delay: a note says how long.
    $departure = filled(Settings::get('departure_at')) ? Carbon::parse(Settings::get('departure_at'), 'UTC') : null;
    $show = $departure && ! JourneyDay::visibleTo(auth()->user())->exists();
    if ($show) {
        $left = max(0, now()->diffInSeconds($departure, false));
        $parts = [
            'days' => [intdiv($left, 86400), __('site.countdown.days')],
            'hours' => [intdiv($left % 86400, 3600), __('site.countdown.hours')],
            'minutes' => [intdiv($left % 3600, 60), __('site.countdown.minutes')],
            'seconds' => [$left % 60, __('site.countdown.seconds')],
        ];
        // Nights still to sleep at home: every started day counts.
        $nights = max(1, (int) ceil($left / 86400));
        $cutoff = TrackingPrivacy::cutoff(auth()->user());
        // Days until visitors see the first day (departure + delay).
        $visibleIn = $cutoff ? max(1, (int) ceil(now()->diffInHours($departure->copy()->addHours((int) Settings::get('public_tracking_delay_hours'))) / 24)) : null;
        $local = $departure->copy()->setTimezone('Europe/Amsterdam')->locale(app()->getLocale());
    }
@endphp
@if ($show)
    <section {{ $attributes->class('container-page relative z-10') }}>
        <div class="countdown relative overflow-hidden rounded-3xl bg-white px-5 py-5 shadow-2xl shadow-forest-950/35 ring-1 ring-sage-200 sm:px-7" data-reveal
             data-countdown="{{ $departure->toIso8601String() }}">
            {{-- The wave pattern peeking in from the right. --}}
            <div class="topo-sand pointer-events-none absolute inset-y-0 right-0 hidden w-1/3 opacity-60 [mask-image:linear-gradient(to_left,black,transparent)] sm:block" aria-hidden="true"></div>

            <div class="relative flex flex-wrap items-center gap-x-4 gap-y-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-bark-700 px-3 py-1 text-sm font-extrabold tracking-wide text-sand-100 uppercase">
                    <svg class="countdown__glass size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h12M6 22h12M7 2c0 6 10 6 10 10S7 16 7 22M17 2c0 6-10 6-10 10s10 4 10 10"/></svg>
                    {{ __('site.countdown.label') }}
                </span>
                <span class="-rotate-2 font-hand text-2xl text-moss-600">{{ __('site.countdown.hand') }}</span>
            </div>

            <div class="relative mt-4" data-countdown-running @if ($left === 0) hidden @endif>
                {{-- Four tear-off calendar pages; a page flips when its number changes (app.js). --}}
                <dl class="grid grid-cols-4 gap-2 sm:gap-4">
                    @foreach ($parts as $unit => [$value, $label])
                        <div class="countdown__page" style="--tilt: {{ [-2, 1.5, -1, 2][$loop->index] }}deg">
                            <dt class="order-2 text-[0.65rem] font-bold tracking-wide text-moss-600 uppercase sm:text-xs">{{ $label }}</dt>
                            <dd class="countdown__number" data-countdown-part="{{ $unit }}" aria-hidden="{{ $unit === 'seconds' ? 'true' : 'false' }}">{{ $unit === 'days' ? $value : str_pad($value, 2, '0', STR_PAD_LEFT) }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- The trail from home to Hanoi, with Coen still waiting at the door. --}}
                <div class="mt-5 flex items-center gap-3 text-sm font-bold text-forest-900">
                    <span class="shrink-0">{{ config('travel.start.name') }}</span>
                    <span class="countdown__trail relative h-6 flex-1" aria-hidden="true">
                        <svg class="countdown__walker bob absolute bottom-1 left-0 size-6 text-bark-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13" cy="4" r="2"/><path d="m9 21 2-6 3 3v3M7 12l3-4 3 1 2 3 3 1"/><path d="M11 9 9 14l2 1"/><rect x="5" y="8" width="4" height="6" rx="1.5" fill="currentColor" opacity=".35"/></svg>
                    </span>
                    <span class="shrink-0">{{ config('travel.destination.name') }}</span>
                </div>

                <p class="mt-3 text-xs text-moss-600">
                    <time datetime="{{ $departure->toIso8601String() }}">{{ __('site.countdown.when', ['date' => $local->translatedFormat('l j F Y'), 'time' => $local->format('H:i')]) }}</time>
                    · <span class="font-hand text-lg text-bark-700">{{ trans_choice('site.countdown.nights', $nights, ['count' => $nights]) }}</span>
                </p>
            </div>

            {{-- When the moment has come (or passed while the page was open). --}}
            <div class="relative mt-3" data-countdown-done @if ($left > 0) hidden @endif>
                <p class="font-display text-3xl font-extrabold text-forest-900 sm:text-4xl">{{ __('site.countdown.done') }}</p>
                @if ($visibleIn)
                    <p class="mt-1 text-moss-600">{{ trans_choice('site.countdown.done_delayed', $visibleIn, ['count' => $visibleIn]) }}</p>
                @endif
            </div>
        </div>
    </section>
@endif
