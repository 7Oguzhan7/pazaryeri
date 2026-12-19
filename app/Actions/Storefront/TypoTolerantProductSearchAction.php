<?php

namespace App\Actions\Storefront;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class TypoTolerantProductSearchAction
{
    public const CACHE_KEY = 'storefront.search_index';

    private const TTL_SECONDS = 600;

    /**
     * Returns matching product IDs ranked by exact, prefix, and Levenshtein typo-tolerant relevance.
     *
     * @return list<int>
     */
    public function matchingIds(string $rawQuery, int $limit = 100): array
    {
        $normalizedQuery = $this->normalize($rawQuery);

        if ($normalizedQuery === '') {
            return [];
        }

        $queryTokens = array_values(array_filter(
            explode(' ', $normalizedQuery),
            static fn (string $token): bool => mb_strlen($token) >= 2,
        ));

        if ($queryTokens === []) {
            $queryTokens = [$normalizedQuery];
        }

        $index = $this->searchIndex();
        $scored = [];

        foreach ($index as $entry) {
            $score = $this->scoreEntry($normalizedQuery, $queryTokens, $entry);

            if ($score > 0) {
                $scored[$entry['id']] = $score;
            }
        }

        arsort($scored, SORT_NUMERIC);

        return array_slice(array_keys($scored), 0, $limit);
    }

    public function normalize(string $value): string
    {
        $lower = mb_strtolower(trim($value), 'UTF-8');
        $folded = strtr($lower, [
            'ç' => 'c',
            'ğ' => 'g',
            'ı' => 'i',
            'İ' => 'i',
            'ö' => 'o',
            'ş' => 's',
            'ü' => 'u',
        ]);

        $clean = preg_replace('/[^a-z0-9]+/u', ' ', $folded) ?? '';

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }

    /**
     * @return list<array{id: int, haystack: string, tokens: list<string>}>
     */
    private function searchIndex(): array
    {
        return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, function (): array {
            return Product::query()
                ->storefrontAvailable()
                ->with(['brand:id,name', 'category:id,name'])
                ->get(['id', 'name', 'brand_id', 'category_id'])
                ->map(function (Product $product): array {
                    $combined = implode(' ', array_filter([
                        $product->name,
                        $product->brand?->name,
                        $product->category?->name,
                    ]));
                    $haystack = $this->normalize($combined);
                    $tokens = array_values(array_unique(array_filter(
                        explode(' ', $haystack),
                        static fn (string $token): bool => $token !== '',
                    )));

                    return [
                        'id' => (int) $product->id,
                        'haystack' => $haystack,
                        'tokens' => $tokens,
                    ];
                })
                ->values()
                ->all();
        });
    }

    /**
     * @param  list<string>  $queryTokens
     * @param  array{id: int, haystack: string, tokens: list<string>}  $entry
     */
    private function scoreEntry(string $normalizedQuery, array $queryTokens, array $entry): int
    {
        $haystack = $entry['haystack'];

        if (str_contains($haystack, $normalizedQuery)) {
            return 1000;
        }

        $totalScore = 0;
        $matchedTokens = 0;

        foreach ($queryTokens as $qToken) {
            $bestTokenScore = 0;

            foreach ($entry['tokens'] as $word) {
                if ($word === $qToken) {
                    $bestTokenScore = max($bestTokenScore, 200);
                    break;
                }

                if (str_contains($word, $qToken) || (strlen($word) >= 3 && str_starts_with($qToken, $word))) {
                    $bestTokenScore = max($bestTokenScore, 140);

                    continue;
                }

                $qLen = strlen($qToken);
                $wLen = strlen($word);

                if ($qLen >= 4 && abs($qLen - $wLen) <= 2) {
                    $maxDistance = $qLen >= 6 ? 2 : 1;
                    $distance = levenshtein($qToken, $word);

                    if ($distance <= $maxDistance) {
                        $bestTokenScore = max($bestTokenScore, 110 - ($distance * 25));

                        continue;
                    }

                    similar_text($qToken, $word, $percent);
                    if ($percent >= 74.0) {
                        $bestTokenScore = max($bestTokenScore, (int) round($percent));
                    }
                }
            }

            if ($bestTokenScore > 0) {
                $matchedTokens++;
                $totalScore += $bestTokenScore;
            }
        }

        if ($matchedTokens === 0) {
            return 0;
        }

        // Çok kelimeli aramada en az yarısı eşleşsin
        $requiredMatches = count($queryTokens) > 1 ? (int) ceil(count($queryTokens) / 2) : 1;

        return $matchedTokens >= $requiredMatches ? $totalScore : 0;
    }
}
