<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Internal\ExtendedExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Internal\UrlParts;
use AndreInocenti\SocialMediaUrlValidator\Platforms\ExtendedTikTokValidator;

final class ExtendedTikTokExtractor extends ExtendedExtractor
{
    protected const VALIDATOR = ExtendedTikTokValidator::class;

    protected function redirectToken(UrlParts $url): string
    {
        return preg_replace('/\.html$/i', '', $url->last());
    }

    protected function directIdentity(UrlParts $url, string $category): array
    {
        $first = strtolower($url->segments[0]);
        $last = $url->last();
        if ($category === 'profile') {
            return [substr($last, 1), null];
        }
        if ($category === 'live' && $first !== 'live') {
            return [substr($url->segments[0], 1), null];
        }
        if ($category === 'playlist' || $category === 'collection') {
            $id = $first === 'player'
                ? $url->parameter('list')
                : substr($last, strrpos($last, '-') + 1);
            return [$id, $id];
        }

        // Legacy validation treats a bare embed version as an alphanumeric video slug.
        if ($first === 'embed' && count($url->segments) === 2 && in_array(strtolower($last), ['v2', 'v3'], true)) {
            return [null, null];
        }

        $id = $first === 'v' ? preg_replace('/\.html$/i', '', $last) : $last;
        return [$id, $id];
    }
}
