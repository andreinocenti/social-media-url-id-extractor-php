<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Internal\ExtendedExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Internal\UrlParts;
use AndreInocenti\SocialMediaUrlValidator\Platforms\RedditValidator;

final class RedditExtractor extends ExtendedExtractor
{
    protected const VALIDATOR = RedditValidator::class;

    protected function directIdentity(UrlParts $url, string $category): array
    {
        if ($category === 'profile' || $category === 'group') {
            return [$url->segments[1], null];
        }
        if ($category === 'feed') {
            return [$this->feedId($url), null];
        }
        if ($category === 'post') {
            $id = $this->postId($url);
            return [$id, 't3_' . $id];
        }
        if ($category === 'comment') {
            return [$url->last(), 't1_' . $url->last()];
        }

        // Only the validated media viewer can supply a nested URL.
        if (in_array($category, ['image', 'video'], true)
            && !in_array(strtolower($url->host), ['i.redd.it', 'v.redd.it'], true)) {
            $url = new UrlParts(rawurldecode($url->parameter('url')));
        }
        $id = $category === 'image' ? explode('.', $url->last(), 2)[0] : $url->last();
        return [$id, $id];
    }

    private function postId(UrlParts $url): string
    {
        if (strcasecmp($url->host, 'redd.it') === 0) {
            return $url->last();
        }

        // /comments/{id}, /gallery/{id}, /poll/{id}, /tb/{id} or an owner-prefixed permalink.
        $hasOwner = in_array(strtolower($url->segments[0]), ['r', 'user', 'u'], true);
        return $url->segments[$hasOwner ? 3 : 1];
    }

    private function feedId(UrlParts $url): string
    {
        $path = preg_replace('~/?\.rss$~i', '', implode('/', $url->segments));
        $parts = explode('/', $path);
        if (strcasecmp($parts[0], 'r') === 0) {
            return $parts[1];
        }
        if (isset($parts[2]) && strcasecmp($parts[2], 'm') === 0) {
            // Exclude the sort tab, even if the feed itself is called "new" or "top".
            return $parts[1] . '/m/' . $parts[3];
        }

        return implode('/', array_slice($parts, 1));
    }
}
