{{-- Several photos in a story (CollageBlock): side by side, a collage with the first photo big, or pinned-up polaroids. --}}
<figure class="article-collage article-collage--{{ $layout }}" style="--n: {{ count($images) }}">
    <div class="article-collage__grid">
        @foreach ($images as $image)
            <figure @class(['article-collage__item', 'polaroid' => $layout === 'polaroids', 'sensitive' => $image['sensitive']]) @if ($image['sensitive']) data-sensitive @endif>
                <div class="relative overflow-hidden">
                    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy">
                    @if ($image['sensitive'])
                        <x-sensitive-overlay />
                    @endif
                </div>
                @if (filled($image['caption']))
                    <figcaption>{{ $image['caption'] }}</figcaption>
                @endif
            </figure>
        @endforeach
    </div>
    @if (filled($caption))
        <figcaption class="article-collage__caption">{{ $caption }}</figcaption>
    @endif
</figure>
