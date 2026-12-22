<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

abstract class AbstractExtractor
{
    /** @var list<array{string, string, ?string}> Pattern, link type and compatible resource category. */
    protected const REDIRECTS = [];

    public function extractId(string $url, PlatformsCategoriesEnum $resourceType): string
    {
        return $this->extractIdentity($url, $resourceType->value)['id'];
    }

    /**
     * @internal
     * @return array{id: string, resourceType: ?string, urn: ?string, canonicalId: ?string, linkType: string}
     * @throws \Exception If the category is unknown or the ID is missing.
     */
    public function extractIdentity(string $url, ?string $resourceType, ?string $linkType = null): array
    {
        $redirect = $resourceType === 'short_link' || $linkType === 'short' || $linkType === 'share';
        $legacyCategory = $resourceType === 'user' ? 'profile' : $resourceType;
        foreach (static::REDIRECTS as [$pattern, $type, $category]) {
            // Validator 1.0.11 reports some short links as profiles or videos.
            if (!$redirect && ($type !== 'short' || $category === null || $category !== $legacyCategory)) {
                continue;
            }
            if (preg_match($pattern, $url, $matches)) {
                return [
                    'id' => $matches['token'],
                    'resourceType' => $category,
                    'linkType' => $type,
                    'canonicalId' => null,
                    'urn' => null,
                ];
            }
        }

        if ($redirect) {
            throw new \InvalidArgumentException("Unable to extract redirect token from URL '{$url}'");
        }

        $category = PlatformsCategoriesEnum::tryFrom($resourceType ?? '');
        if (!$category) {
            throw new \Exception("Social Media resource type is not supported ", 1);
        }

        $id = $this->extractQueryId($url, $category);
        $matches = [];
        if ($id === null) {
            foreach ($this->getPatterns($category) as $pattern) {
                if (preg_match($pattern, $url, $matches)) {
                    $id = $matches['id'] ?? $matches[1];
                    break;
                }
            }
        }
        if ($id === null) {
            throw new \InvalidArgumentException(
                sprintf("Unable to extract %s ID from URL '%s'", $resourceType, $url)
            );
        }

        [$canonicalId, $urn] = $this->publicationIdentity($category, $id, $matches);
        return [
            'id' => $id,
            'resourceType' => $resourceType,
            'linkType' => 'direct',
            'canonicalId' => $canonicalId,
            'urn' => $urn,
        ];
    }

    /** @return array{?string, ?string} Canonical content ID and optional URN. */
    protected function publicationIdentity(PlatformsCategoriesEnum $category, string $id, array $matches): array
    {
        return match ($category) {
            PlatformsCategoriesEnum::POST, PlatformsCategoriesEnum::VIDEO, PlatformsCategoriesEnum::SHORTS,
            PlatformsCategoriesEnum::REEL, PlatformsCategoriesEnum::STORY, PlatformsCategoriesEnum::IGTV,
            PlatformsCategoriesEnum::PLAYLIST => [$id, null],
            default => [null, null],
        };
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

    /** @return string[] */
    abstract protected function getPatterns(PlatformsCategoriesEnum $resourceType): array;
}
