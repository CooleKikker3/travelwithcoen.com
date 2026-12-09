<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\View\View;

/**
 * GET /preview/{article}/{locale} (signed, temporary; Article::previewUrl()) — shows any article, drafts included,
 * exactly as visitors will see it once published. Not indexed, not counted as a read. Buttons in the CMS and the app.
 */
class ArticlePreviewController extends Controller
{
    public function __invoke(Article $article, string $locale): View
    {
        app()->setLocale($locale);
        $article->load(['country', 'gallery', 'journeyDay']);
        $article->published_at ??= now(); // a draft has no date yet: show it as if published now (not saved)

        return view('articles.show', [
            'article' => $article,
            'isTranslated' => $article->isTranslated($locale),
            'alternates' => [],
            'switchUrls' => collect(array_keys(config('travel.locales')))->mapWithKeys(fn (string $l) => [$l => $article->previewUrl($l)])->all(),
            'preview' => true,
        ]);
    }
}
