<?php

namespace App\Actions\Storefront;

class GetProductFilterOptions
{
    public function __construct(
        private readonly StorefrontCache $cache,
    ) {}

    /**
     * @return array{categories: array<int, array{id: int, name: string, slug: string}>, brands: array<int, array{id: int, name: string, slug: string}>, colors: list<string>, sizes: list<string>}
     */
    public function handle(): array
    {
        return $this->cache->filterOptions();
    }
}
