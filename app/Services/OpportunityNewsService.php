<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

class OpportunityNewsService
{
    private const KEYWORDS = [
        'student',
        'students',
        'stem',
        'challenge',
        'competition',
        'opportunity',
        'opportunities',
        'internship',
        'scholarship',
        'hackathon',
        'learning',
        'educator',
        'education',
    ];

    public function latest(int $limit = 4): array
    {
        $limit = max(1, $limit);
        $ttl = now()->addMinutes((int) config('services.opportunity_news.ttl_minutes', 120));

        return array_slice(Cache::remember('opportunity-news.latest.v3', $ttl, fn () => $this->fetch()), 0, $limit);
    }

    private function fetch(): array
    {
        $items = collect();

        foreach ((array) config('services.opportunity_news.feeds', []) as $feedUrl) {
            try {
                $response = Http::timeout(8)->accept('application/rss+xml, application/xml, text/xml')->get($feedUrl);

                if (! $response->successful()) {
                    continue;
                }

                $items = $items->merge($this->parseRss($response->body(), $feedUrl));
            } catch (Throwable) {
                continue;
            }
        }

        $unique = $items
            ->unique('url')
            ->sortByDesc(fn (array $item) => $item['published_at']?->timestamp ?? 0)
            ->values();

        $filtered = $unique->filter(fn (array $item) => $this->isRelevant($item))->values();

        return ($filtered->isNotEmpty() ? $filtered : $unique)
            ->take(max(4, (int) config('services.opportunity_news.limit', 4)))
            ->map(fn (array $item) => [
                ...$item,
                'published_label' => $item['published_at'] instanceof CarbonInterface
                    ? $item['published_at']->translatedFormat('d M Y')
                    : null,
                'published_at' => $item['published_at']?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseRss(string $body, string $feedUrl): array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body);
        libxml_clear_errors();

        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $source = (string) ($xml->channel->title ?? parse_url($feedUrl, PHP_URL_HOST));
        $items = [];

        foreach ($xml->channel->item ?? [] as $item) {
            $title = trim((string) ($item->title ?? ''));
            $url = trim((string) ($item->link ?? ''));

            if ($title === '' || $url === '') {
                continue;
            }

            $summary = trim(strip_tags((string) ($item->description ?? '')));
            $published = $this->parseDate((string) ($item->pubDate ?? ''));

            $items[] = [
                'title' => Str::limit($title, 92),
                'summary' => Str::limit(html_entity_decode($summary, ENT_QUOTES | ENT_HTML5), 170),
                'url' => $url,
                'source' => Str::limit($source, 42),
                'published_at' => $published,
                'image_url' => $this->extractImageUrl($item) ?: $this->fallbackImage(count($items)),
            ];
        }

        return $items;
    }

    private function fallbackImage(int $index): string
    {
        $images = (array) config('services.opportunity_news.fallback_images', []);

        if ($images === []) {
            return (string) config('services.opportunity_news.fallback_image');
        }

        return $images[$index % count($images)];
    }

    private function parseDate(string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function extractImageUrl(SimpleXMLElement $item): ?string
    {
        $media = $item->children('media', true);
        $contentUrl = (string) ($media->content?->attributes()?->url ?? '');
        $thumbnailUrl = (string) ($media->thumbnail?->attributes()?->url ?? '');
        $enclosureUrl = (string) ($item->enclosure?->attributes()?->url ?? '');

        return collect([$contentUrl, $thumbnailUrl, $enclosureUrl])
            ->first(fn (?string $url) => filled($url) && Str::startsWith($url, ['http://', 'https://']));
    }

    private function isRelevant(array $item): bool
    {
        $text = Str::lower(($item['title'] ?? '').' '.($item['summary'] ?? ''));

        return collect(self::KEYWORDS)->contains(fn (string $keyword) => Str::contains($text, $keyword));
    }
}
