<?php

use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('lroute')) {
    /**
     * Generate a URL for a named public route in the given (or current) locale.
     * The default locale has no prefix; other locales use a "{locale}." route name prefix.
     */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === config('app.fallback_locale')
            ? route($name, $parameters)
            : route("{$locale}.{$name}", $parameters);
    }
}

if (! function_exists('stories_url')) {
    /**
     * The stories section on the Journey page, optionally filtered by article type and/or tag.
     */
    function stories_url(?string $type = null, ?string $tag = null, ?string $locale = null): string
    {
        return lroute('stories', array_filter(['type' => $type, 'tag' => $tag]), $locale);
    }
}

if (! function_exists('page_title')) {
    /**
     * The browser title, the same everywhere (site, admin, coming-soon page): "Travel with Coen | <page>".
     * The pattern is the website text site.title_format (editable in the CMS); without a page the tagline is used.
     */
    function page_title(?string $page = null, ?string $locale = null): string
    {
        return __('site.title_format', [
            'site' => __('site.name', [], $locale),
            'page' => filled($page) ? trim(strip_tags($page)) : __('site.tagline', [], $locale),
        ], $locale);
    }
}

if (! function_exists('meta_text')) {
    /**
     * Plain text for a meta description: tags stripped, white space collapsed, cut on a whole word at about 155 characters.
     */
    function meta_text(?string $text, int $max = 155): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5)));
        if ($text === '') {
            return null;
        }
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);

        return rtrim(mb_substr($cut, 0, mb_strrpos($cut, ' ') ?: $max - 1), ' ,;:.-–').'…';
    }
}

if (! function_exists('admin_url')) {
    /**
     * Link into the CMS for the admin bar on the site; null for everyone who is not an admin.
     * A Filament resource with a record = its edit page, without = its list; a Filament page = that page.
     */
    function admin_url(string $target, ?Model $record = null): ?string
    {
        if (! auth()->user()?->isAdmin()) {
            return null;
        }

        if (is_subclass_of($target, Filament\Resources\Resource::class)) {
            return $record ? $target::getUrl('edit', ['record' => $record]) : $target::getUrl('index');
        }

        return $target::getUrl();
    }
}
