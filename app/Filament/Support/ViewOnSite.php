<?php

namespace App\Filament\Support;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Country;
use App\Models\EquipmentItem;
use App\Models\Faq;
use Closure;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * "Pagina bekijken": opens the page on the website (Dutch) in a new tab. On edit pages and table rows it opens the
 * record's own page (articles that are not online yet: the preview link); on list pages the overview page.
 * The website has a black admin bar with "Pagina aanpassen" to come back (x-admin-bar).
 */
class ViewOnSite
{
    /** For an edit page or a table row. */
    public static function record(): Action
    {
        return self::action(fn (Model $record) => self::urlFor($record))
            ->label(fn (Model $record) => $record instanceof Article && ! self::isOnline($record) ? 'Voorbeeld' : 'Pagina bekijken')
            ->visible(fn (Model $record) => self::urlFor($record) !== null);
    }

    /** For a list page: the overview page on the site. */
    public static function page(string $route): Action
    {
        return self::action(fn () => lroute($route, [], 'nl'));
    }

    public static function urlFor(Model $record): ?string
    {
        return match (true) {
            $record instanceof Article => self::isOnline($record) ? $record->url('nl') : $record->previewUrl(),
            $record instanceof EquipmentItem => $record->is_public ? $record->url('nl') : null,
            $record instanceof Country => $record->is_published ? $record->url('nl') : null,
            $record instanceof Faq => $record->is_public ? lroute('faq', [], 'nl').'#faq-'.$record->id : null,
            default => null,
        };
    }

    private static function isOnline(Article $article): bool
    {
        return $article->status === ArticleStatus::Published && $article->published_at?->isPast();
    }

    private static function action(Closure $url): Action
    {
        return Action::make('viewOnSite')->label('Pagina bekijken')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
            ->url($url, shouldOpenInNewTab: true);
    }
}
