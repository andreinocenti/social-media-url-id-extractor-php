<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Internal\ExtendedExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Internal\UrlParts;
use AndreInocenti\SocialMediaUrlValidator\Platforms\ThreadsValidator;

final class ThreadsExtractor extends ExtendedExtractor
{
    protected const VALIDATOR = ThreadsValidator::class;

    protected function directIdentity(UrlParts $url, string $category): array
    {
        $first = rawurldecode($url->segments[0]);
        if ($category === 'profile') {
            return [substr($first, 1), null];
        }

        // A shortcode can itself be "media" or "embed".
        $id = $url->segments[str_starts_with($first, '@') ? 2 : 1];
        return [$id, $id];
    }
}
