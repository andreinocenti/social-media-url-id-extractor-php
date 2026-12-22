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

    protected function getUrn(array $matches): ?string
    {
        return null;
    }

    /** @return string[] */
    abstract protected function getPatterns(PlatformsCategoriesEnum $resourceType): array;
}
