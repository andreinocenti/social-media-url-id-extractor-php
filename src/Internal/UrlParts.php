<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Internal;

/** @internal Split a validated URL without normalizing its identifiers. */
final class UrlParts
{
    public readonly string $host;
    /** @var list<string> */
    public readonly array $segments;
    private readonly string $query;

    public function __construct(string $url)
    {
        $parts = parse_url(preg_match('~^https?://~i', $url) ? $url : 'https://' . $url);
        if (!isset($parts['host'])) {
            throw new \InvalidArgumentException("Unable to parse URL '{$url}'");
        }

        $this->host = $parts['host'];
        $path = trim($parts['path'] ?? '', '/');
        $this->segments = $path === '' ? [] : explode('/', $path);
        $this->query = $parts['query'] ?? '';
    }

    public function last(): string
    {
        return $this->segments[array_key_last($this->segments)] ?? '';
    }

    // The extended validators use the first match, including empty values.
    public function parameter(string $name): ?string
    {
        foreach (explode('&', $this->query) as $pair) {
            $parts = explode('=', $pair, 2);
            if (strcasecmp($parts[0], $name) === 0) {
                return $parts[1] ?? '';
            }
        }

        return null;
    }
}
