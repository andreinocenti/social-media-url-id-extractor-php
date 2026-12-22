<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

abstract class AbstractExtractor
{
    protected const SHORT_LINK_PATTERNS = [];

    public function extractId(string $url, PlatformsCategoriesEnum $resourceType): string
    {
        return $this->extractIdentity($url, $resourceType->value)['id'];
    }

    /**
     * @internal
     * @return array{id: string, resourceType: string, urn: ?string}
     * @throws \Exception If the category is unknown or the ID is missing.
     */
    public function extractIdentity(string $url, string $resourceType): array
    {
        // Validator 1.0.11 has no short_link enum case.
        if ($resourceType === 'short_link') {
            $patterns = static::SHORT_LINK_PATTERNS;
        } else {
            $category = PlatformsCategoriesEnum::tryFrom($resourceType);
            if (!$category) {
                throw new \Exception("Social Media resource type is not supported ", 1);
            }
            $queryId = $this->extractQueryId($url, $category);
            if ($queryId !== null) {
                return ['id' => $queryId, 'resourceType' => $resourceType, 'urn' => null];
            }
            $patterns = $this->getPatterns($category);
        }

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                // Older validators classify some redirect tokens as profiles or videos.
                return [
                    'id' => $matches['token'] ?? $matches['id'] ?? $matches[1],
                    'resourceType' => isset($matches['token']) ? 'short_link' : $resourceType,
                    'urn' => $this->getUrn($matches),
                ];
            }
        }

        throw new \InvalidArgumentException(
            sprintf("Unable to extract %s ID from URL '%s'", $resourceType, $url)
        );
    }

    protected function extractQueryId(string $url, PlatformsCategoriesEnum $resourceType): ?string
    {
        return null;
    }

    protected function queryParameter(string $url, string $name): ?string
    {
        $query = parse_url($url, PHP_URL_QUERY);
        if (!is_string($query)) {
            return null;
        }

        // Prefer the first exact key. Keep legacy uppercase keys when no exact key exists.
        $fallback = null;
        foreach (explode('&', $query) as $pair) {
            $parts = explode('=', $pair, 2);
            if ($parts[0] === $name) {
                return $parts[1] ?? '';
            }
            if ($fallback === null && strcasecmp($parts[0], $name) === 0) {
                $fallback = $parts[1] ?? '';
            }
        }

        return $fallback;
    }

    protected function getUrn(array $matches): ?string
    {
        return null;
    }

    /** @return string[] */
    abstract protected function getPatterns(PlatformsCategoriesEnum $resourceType): array;
}
