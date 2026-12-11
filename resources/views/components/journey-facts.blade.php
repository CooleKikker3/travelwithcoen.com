@php
    // The plan in a few facts (texts editable under "Website texts").
    $facts = [
        [__('site.home.facts.departure'), ucfirst(__('site.departure'))],
        [__('site.home.facts.duration'), __('site.home.facts.duration_value')],
        [__('site.home.facts.daily'), __('site.home.facts.daily_value')],
        [__('site.home.facts.pack'), __('site.home.facts.pack_value')],
    ];
@endphp
{{-- Key facts of the journey: plain cards, a slight tilt and a handwritten value. --}}
<section {{ $attributes }}>
    <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($facts as [$label, $value])
            <div class="rounded-2xl border-t-4 border-fern-300 bg-white px-5 py-4 shadow-sm ring-1 ring-sage-200" data-reveal style="--i: {{ $loop->index }}; --tilt: {{ [1, -1, 1, -1][$loop->index % 4] }}deg">
                <dt class="text-xs font-bold tracking-wide text-moss-600 uppercase">{{ $label }}</dt>
                <dd class="mt-1 font-hand text-2xl leading-tight text-forest-900">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</section>
