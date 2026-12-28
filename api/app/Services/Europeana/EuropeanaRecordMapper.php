<?php

declare(strict_types=1);

namespace App\Services\Europeana;

use App\DTOs\Europeana\ArtifactCandidate;
use App\Enums\DiscardReason;

/**
 * Maps one raw Europeana Search API item to an import candidate, strictly in English.
 * Records without an English title, an English description of at least five words, an image URL,
 * or a parseable year are discarded.
 */
final class EuropeanaRecordMapper
{
    private const string ENGLISH = 'en';

    private const string DEFAULT_LANGUAGE = 'def';

    private const int MIN_DESCRIPTION_WORDS = 5;

    public function __construct(private readonly EuropeanaDateParser $dateParser) {}

    /**
     * @param  array<string, mixed>  $item
     */
    public function map(array $item): ArtifactCandidate|DiscardReason
    {
        $title = $this->english($item, 'dcTitleLangAware');
        $description = $this->english($item, 'dcDescriptionLangAware');

        if ($title === null || $description === null || ! $this->isLongEnough($description)) {
            return DiscardReason::NonEnglish;
        }

        $imageUrl = $this->url($this->first($item, 'edmIsShownBy'), 1000);

        if ($imageUrl === null) {
            return DiscardReason::MissingImage;
        }

        return $this->withDate($item, $title, $description, $imageUrl);
    }

    /**
     * Only words that start with a letter count, so page numbers and years do not.
     */
    private function isLongEnough(string $description): bool
    {
        return preg_match_all('/(?<![\p{L}\p{N}])\p{L}[\p{L}\p{M}\p{N}\'’-]*/u', $description) >= self::MIN_DESCRIPTION_WORDS;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function withDate(array $item, string $title, string $description, string $imageUrl): ArtifactCandidate|DiscardReason
    {
        $dateRaw = $this->dateRaw($item);
        $year = $this->dateParser->parse($dateRaw);

        if ($dateRaw === null || $year === null) {
            return DiscardReason::InvalidDate;
        }

        return $this->candidate($item, $title, $description, $imageUrl, $year, $dateRaw);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function candidate(array $item, string $title, string $description, string $imageUrl, int $year, string $dateRaw): ArtifactCandidate
    {
        return new ArtifactCandidate(
            europeanaId: (string) $item['id'],
            title: $this->limit($title, 500),
            titleOriginal: $this->limit($this->original($item, 'dcTitleLangAware'), 500),
            description: $description,
            descriptionOriginal: $this->original($item, 'dcDescriptionLangAware'),
            year: $year,
            dateRaw: $dateRaw,
            material: $this->limit($this->english($item, 'dcFormatLangAware'), 255),
            imageUrl: $imageUrl,
            sourceUrl: $this->url($this->sourceUrl($item), 500),
            rightsUrl: $this->url($this->first($item, 'rights'), 255),
            dataProvider: $this->limit($this->first($item, 'dataProvider'), 255),
        );
    }

    /**
     * Europeana's normalised `year` values, verbatim. Several values describe a range, e.g. "-300/-700".
     *
     * @param  array<string, mixed>  $item
     */
    private function dateRaw(array $item): ?string
    {
        $years = array_values(array_unique(array_filter((array) ($item['year'] ?? []), 'is_string')));

        return $years === [] ? null : mb_substr(implode('/', $years), 0, 100);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function english(array $item, string $field): ?string
    {
        return $this->clean($item[$field][self::ENGLISH][0] ?? null);
    }

    /**
     * The provider's own wording: the `def` entry, otherwise the first non-English one.
     *
     * @param  array<string, mixed>  $item
     */
    private function original(array $item, string $field): ?string
    {
        $values = (array) ($item[$field] ?? []);
        unset($values[self::ENGLISH]);
        $preferred = $values[self::DEFAULT_LANGUAGE] ?? reset($values);

        return is_array($preferred) ? $this->clean($preferred[0] ?? null) : null;
    }

    /**
     * The Europeana item page without the `utm_*` tracking query, which carries the API key.
     *
     * @param  array<string, mixed>  $item
     */
    private function sourceUrl(array $item): ?string
    {
        $guid = $this->clean($item['guid'] ?? null);

        return $guid === null ? null : explode('?', $guid, 2)[0];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function first(array $item, string $field): ?string
    {
        $values = (array) ($item[$field] ?? []);

        return $this->clean(reset($values));
    }

    private function clean(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }

    /**
     * Over-long URLs are dropped rather than cut, because a truncated URL is broken.
     */
    private function url(?string $url, int $maxLength): ?string
    {
        $isHttp = $url !== null && preg_match('#^https?://#i', $url) === 1;

        return $isHttp && mb_strlen($url) <= $maxLength ? $url : null;
    }

    private function limit(?string $text, int $maxLength): ?string
    {
        return $text === null ? null : mb_substr($text, 0, $maxLength);
    }
}
