<?php

use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\AbstractExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;

it('returns the first capture even when a subclass names a nested group id', function () {
    $extractor = new class extends AbstractExtractor {
        protected function getPatterns(Category $resourceType): array
        {
            return ['~^https://example\.org/post/((?<id>[0-9]+)-[A-Z]+)$~'];
        }
    };

    expect($extractor->extractId('https://example.org/post/123-ABC', Category::POST))->toBe('123-ABC');
});
