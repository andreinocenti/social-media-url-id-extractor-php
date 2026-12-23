<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Internal\ExtendedExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Internal\UrlParts;
use AndreInocenti\SocialMediaUrlValidator\Platforms\KwaiValidator;

final class KwaiExtractor extends ExtendedExtractor
{
    protected const VALIDATOR = KwaiValidator::class;

    protected function redirectToken(UrlParts $url): string
    {
        // /u/@name/code carries a token, while /u/@name only carries the handle.
        return ltrim(rawurldecode($url->last()), '@');
    }

    protected function directIdentity(UrlParts $url, string $category): array
    {
        if ($category === 'profile') {
            return [ltrim(rawurldecode($url->last()), '@'), null];
        }

        // Mobile /photo/{userId}/{postId} also ends with the content ID.
        return [$url->last(), $url->last()];
    }
}
