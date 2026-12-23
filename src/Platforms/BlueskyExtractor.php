<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Internal\ExtendedExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Internal\UrlParts;
use AndreInocenti\SocialMediaUrlValidator\Platforms\BlueskyValidator;

final class BlueskyExtractor extends ExtendedExtractor
{
    protected const VALIDATOR = BlueskyValidator::class;

    private const COLLECTIONS = [
        'post' => 'app.bsky.feed.post',
        'feed' => 'app.bsky.feed.generator',
        'list' => 'app.bsky.graph.list',
        'starter_pack' => 'app.bsky.graph.starterpack',
    ];

    protected function directIdentity(UrlParts $url, string $category): array
    {
        $segments = $url->segments;
        if ($segments === []) {
            return [$url->host, null];
        }

        $actor = rawurldecode($segments[1]);
        if ($category === 'profile' || ($category === 'feed' && count($segments) === 3)) {
            // An actor's RSS feed has no record key.
            return [$actor, null];
        }

        $key = rawurldecode($segments[$category === 'starter_pack' ? 2 : 3]);
        // Record keys are scoped to a repository and collection. Handles can change owners.
        $collection = self::COLLECTIONS[$category];
        $canonicalId = str_starts_with($actor, 'did:') ? "at://{$actor}/{$collection}/{$key}" : null;
        return [$key, $canonicalId];
    }
}
