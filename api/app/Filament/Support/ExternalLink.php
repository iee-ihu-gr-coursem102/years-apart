<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/**
 * Renders an external museum/licence URL as a link that opens safely in a new tab.
 * Only http(s) URLs become links; anything else is shown as escaped text.
 */
final class ExternalLink
{
    public static function html(?string $url): ?HtmlString
    {
        if ($url === null || $url === '') {
            return null;
        }

        $escaped = e($url);

        if (preg_match('#^https?://#i', $url) !== 1) {
            return new HtmlString($escaped);
        }

        return new HtmlString(
            '<a href="'.$escaped.'" target="_blank" rel="noopener noreferrer" class="text-primary-600 underline break-all">'.$escaped.'</a>',
        );
    }
}
