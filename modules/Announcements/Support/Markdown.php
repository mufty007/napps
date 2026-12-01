<?php

namespace Modules\Announcements\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;

/**
 * Safe Markdown for news, job and event write-ups. Raw HTML is stripped and
 * javascript:/data: links dropped, so authors cannot inject markup. Single
 * line breaks are kept (older posts were plain text), and a top-level
 * heading renders as h2 because the page title is the only h1.
 */
final class Markdown
{
    public static function render(?string $text): HtmlString
    {
        if (blank($text)) {
            return new HtmlString('');
        }

        $html = Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 10,
            'renderer' => ['soft_break' => "<br>\n"],
            'external_link' => [
                'internal_hosts' => [(string) parse_url((string) config('app.url'), PHP_URL_HOST)],
                'open_in_new_window' => true,
                'nofollow' => 'external',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ], [new ExternalLinkExtension]);

        // "# Heading" becomes an h2 like "## Heading": the page title is the only h1.
        $html = (string) preg_replace('/<(\/?)h1(\s[^>]*)?>/', '<$1h2$2>', $html);

        return new HtmlString($html);
    }

    /** Plain text for cards and meta descriptions. */
    public static function plain(?string $text, int $limit = 160): string
    {
        $plain = strip_tags((string) Str::markdown((string) $text, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
        $plain = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($plain, ENT_QUOTES | ENT_HTML5)));

        return Str::limit($plain, $limit);
    }

    /** About 200 words a minute, at least one. */
    public static function readingMinutes(?string $text): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $text)) / 200));
    }
}
