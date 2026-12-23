<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Internal\ExtendedExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Internal\UrlParts;
use AndreInocenti\SocialMediaUrlValidator\Platforms\TwitchValidator;

final class TwitchExtractor extends ExtendedExtractor
{
    protected const VALIDATOR = TwitchValidator::class;

    protected function directIdentity(UrlParts $url, string $category): array
    {
        $host = strtolower($url->host);
        $last = $url->last();
        if ($host === 'player.twitch.tv') {
            // The validator already chose channel, video or collection in priority order.
            if ($category === 'live') {
                return [$url->parameter('channel'), null];
            }
            $id = $url->parameter($category);
            if ($category === 'video') {
                $id = preg_replace('/^v/i', '', $id);
            }
            return [$id, $id];
        }

        if ($category === 'channel') {
            return [$url->segments[0], null];
        }
        if ($category === 'chat') {
            return [$url->segments[1], null];
        }
        if ($category === 'group') {
            return [$last, null];
        }

        $id = match (true) {
            $host === 'clips.twitch.tv' && strcasecmp($url->segments[0], 'embed') === 0 => $url->parameter('clip'),
            $category === 'video' && strcasecmp($last, 'schedule') === 0 => $url->parameter('vodID'),
            default => $last,
        };
        return [$id, $id];
    }
}
