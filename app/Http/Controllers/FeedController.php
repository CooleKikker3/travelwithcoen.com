<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    /**
     * GET /feed, /nl/feed — RSS 2.0 with the 20 newest published stories in the page language
     * (a story that is not translated shows its original text, like on the site).
     */
    public function __invoke(): Response
    {
        $locale = app()->getLocale();
        $articles = Article::published()->latest('published_at')->limit(20)->get();
        $e = fn (?string $value) => htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $items = $articles->map(function (Article $article) use ($e, $locale) {
            $url = $article->isTranslated($locale) ? $article->url($locale) : $article->url($article->originalLocale());

            return '<item>'
                .'<title>'.$e($article->translate('title')).'</title>'
                .'<link>'.$e($url).'</link>'
                .'<guid isPermaLink="true">'.$e($url).'</guid>'
                .'<pubDate>'.$article->published_at->toRfc2822String().'</pubDate>'
                .'<description>'.$e(meta_text($article->translate('excerpt'), 500)).'</description>'
                .($article->coverUrl() ? '<enclosure url="'.$e($article->coverUrl()).'" type="'.(str_ends_with(strtolower($article->coverUrl()), '.png') ? 'image/png' : 'image/jpeg').'" length="0"/>' : '')
                .'</item>';
        })->implode("\n");

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
            .'<title>'.$e(__('site.feed.title')).'</title>'
            .'<link>'.$e(lroute('stories')).'</link>'
            .'<atom:link href="'.$e(lroute('feed')).'" rel="self" type="application/rss+xml"/>'
            .'<description>'.$e(meta_text(__('site.meta.stories'))).'</description>'
            .'<language>'.$locale.'</language>'
            .($articles->isNotEmpty() ? '<lastBuildDate>'.$articles->max('updated_at')->toRfc2822String().'</lastBuildDate>' : '')
            ."\n".$items."\n"
            .'</channel></rss>';

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
