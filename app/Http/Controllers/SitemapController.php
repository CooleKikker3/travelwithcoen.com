<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Country;
use App\Models\EquipmentItem;
use App\Models\GalleryItem;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    /** XML sitemap: every public page in every language, with its translations (hreflang) and last change. */
    public function __invoke(): Response
    {
        $locales = array_keys(config('travel.locales'));
        $latestStory = Article::published()->max('updated_at');
        $pages = [];

        // An empty gallery has noindex: leave it out until there is something to see.
        $names = ['home', 'journey', 'live', 'stories', 'equipment', 'gallery', 'about', 'faq', 'privacy'];
        if (! GalleryItem::public()->exists()) {
            $names = array_values(array_diff($names, ['gallery']));
        }

        foreach ($names as $name) {
            $pages[] = [
                'urls' => collect($locales)->mapWithKeys(fn ($locale) => [$locale => lroute($name, [], $locale)])->all(),
                'lastmod' => in_array($name, ['home', 'journey']) && $latestStory ? Carbon::parse($latestStory) : null,
            ];
        }

        // Countries without content yet have noindex: leave them out until there is something to read.
        foreach (Country::published()->get()->reject->hasNoContent() as $country) {
            $pages[] = [
                'urls' => collect($locales)->mapWithKeys(fn ($locale) => [$locale => $country->url($locale)])->all(),
                'lastmod' => $country->updated_at,
            ];
        }

        foreach (EquipmentItem::public()->get() as $item) {
            $pages[] = [
                'urls' => collect($locales)->filter(fn ($locale) => $item->isTranslated($locale))
                    ->mapWithKeys(fn ($locale) => [$locale => $item->url($locale)])->all(),
                'lastmod' => $item->updated_at,
            ];
        }

        foreach (Article::published()->get() as $article) {
            $pages[] = [
                // Only languages the story is actually written in.
                'urls' => collect($locales)->filter(fn ($locale) => $article->isTranslated($locale))
                    ->mapWithKeys(fn ($locale) => [$locale => $article->url($locale)])->all(),
                'lastmod' => $article->updated_at,
            ];
        }

        return response()->view('sitemap', ['pages' => $pages, 'default' => $locales[0]])->header('Content-Type', 'application/xml');
    }
}
