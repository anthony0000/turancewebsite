<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Language support for the public website. Each public route is registered once per language:
 * "about.show" at /about in English and "fr.about.show" at /fr/about in French. Everything here
 * takes the plain English route name and works out the rest.
 */
final class Locales
{
    /** @return array<string, array<string, string>> */
    public static function supported(): array
    {
        return config('locales.supported');
    }

    public static function default(): string
    {
        return config('locales.default');
    }

    /** The current public language; anything unsupported counts as the default. */
    public static function current(): string
    {
        $locale = app()->getLocale();

        return isset(self::supported()[$locale]) ? $locale : self::default();
    }

    public static function isDefault(): bool
    {
        return self::current() === self::default();
    }

    /** One setting of the current language, such as its hreflang code. */
    public static function setting(string $key): string
    {
        return self::supported()[self::current()][$key];
    }

    /** route(), in the current language when that page exists in it. */
    public static function route(string $name, mixed $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        $locale ??= self::current();
        $localized = $locale.'.'.$name;

        return route($locale !== self::default() && Route::has($localized) ? $localized : $name, $parameters, $absolute);
    }

    /** The current route's name without its language prefix. */
    public static function routeName(?Request $request = null): string
    {
        $name = (string) ($request ?? request())->route()?->getName();
        $prefix = Str::before($name, '.');

        return $prefix !== self::default() && isset(self::supported()[$prefix]) ? Str::after($name, '.') : $name;
    }

    /** request()->routeIs(), whatever the language. */
    public static function routeIs(string ...$patterns): bool
    {
        return Str::is($patterns, self::routeName());
    }

    /**
     * The current page's path in every language, or nothing when it only exists in one.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function alternates(array $query = []): array
    {
        $name = self::routeName();

        if ($name === '' || ! self::isTranslated($name)) {
            return [];
        }

        // Only what the address itself contains: Route::view() adds its own settings to parameters().
        $route = request()->route();
        $parameters = [...Arr::only($route->parameters(), $route->parameterNames()), ...$query];

        return collect(self::supported())
            ->map(fn (array $settings, string $locale): string => self::route($name, $parameters, false, $locale))
            ->all();
    }

    /**
     * Site content from config with its wording translated. Values without a translation
     * (routes, image paths, colours) come back unchanged.
     */
    public static function config(string $key, mixed $default = null): mixed
    {
        $value = config($key, $default);

        return self::isDefault() ? $value : self::translate($value);
    }

    /**
     * A translated line with simple markup, so a sentence stays whole for translators:
     * "[words]" is wrapped in $tag and "|" is a line break. All text is escaped.
     *
     * @param  string  $tag  The opening tag, written by us and never taken from content.
     */
    public static function rich(string $key, string $tag = '<span class="tn-gold">'): HtmlString
    {
        $close = '</'.Str::of($tag)->after('<')->before('>')->before(' ').'>';

        return new HtmlString(strtr(e(__($key)), ['[' => $tag, ']' => $close, '|' => '<br>']));
    }

    /** rich(), with the bracketed words as a link. */
    public static function link(string $key, string $url): HtmlString
    {
        return self::rich($key, '<a href="'.e($url).'">');
    }

    public static function price(float|int $amount): string
    {
        return str_replace(':amount', number_format($amount, 0, '', self::setting('thousands')), self::setting('price'));
    }

    /** A date written in English in config, in the current language's own format. */
    public static function date(string $date): string
    {
        return self::isDefault() ? $date : Carbon::parse($date)->locale(self::current())->isoFormat('LL');
    }

    private static function isTranslated(string $name): bool
    {
        return collect(self::supported())->keys()
            ->reject(fn (string $locale): bool => $locale === self::default())
            ->contains(fn (string $locale): bool => Route::has($locale.'.'.$name));
    }

    /** @param  array<string, string>|null  $lines */
    private static function translate(mixed $value, ?array $lines = null): mixed
    {
        // Look only in lang/{locale}.json: __() would also read "auth.x"-style values as file keys.
        $lines ??= self::lines(self::current());

        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => self::translate($item, $lines), $value);
        }

        return is_string($value) ? ($lines[$value] ?? $value) : $value;
    }

    /** @return array<string, string> */
    private static function lines(string $locale): array
    {
        static $loaded = [];

        return $loaded[$locale] ??= app('translator')->getLoader()->load($locale, '*', '*');
    }
}
