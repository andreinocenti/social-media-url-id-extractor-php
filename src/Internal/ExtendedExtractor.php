<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Internal;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

/** @internal Shared behavior for platforms enabled by validator 1.2. */
abstract class ExtendedExtractor implements PlatformExtractorInterface
{
    final public function extractId(string $url, PlatformsCategoriesEnum $resourceType): string
    {
        $category = $resourceType->value === 'user' ? 'profile' : $resourceType->value;
        return $this->extractIdentity($url, $category)['id'];
    }

    /**
     * @internal
     * @return array{id: string, resourceType: ?string, urn: null, canonicalId: ?string, linkType: string}
     */
    final public function extractIdentity(string $url, ?string $resourceType, ?string $linkType = null): array
    {
        if (!class_exists(ExtendedUrlValidator::class)) {
            throw new \LogicException('Extended extraction requires php-social-media-url-validator 1.2 or later.');
        }

        // Check the platform even for direct extractId() calls and custom validators.
        $class = static::VALIDATOR;
        $validator = new $class();
        if ($validator->detectUrlCategory($url) !== $resourceType
            || ($resourceType === null && !$validator->matches($url))) {
            throw new \InvalidArgumentException("Unable to extract {$resourceType} ID from URL '{$url}'");
        }

        // A custom classifier must never turn a redirect token into a canonical ID.
        $type = (new ExtendedUrlValidator())->detectLinkType($url);
        if ($linkType !== null && $linkType !== $type) {
            throw new \InvalidArgumentException("Link type does not match URL '{$url}'");
        }

        $parts = new UrlParts($url);
        if ($type === 'short' || $type === 'share') {
            $id = $this->redirectToken($parts);
            $canonicalId = null;
        } elseif ($type === 'direct' && $resourceType !== null) {
            [$id, $canonicalId] = $this->directIdentity($parts, $resourceType);
        } else {
            throw new \Exception("Social Media resource type is not supported ", 1);
        }

        if ($id === '' || $id === null) {
            throw new \InvalidArgumentException("Unable to extract {$resourceType} ID from URL '{$url}'");
        }

        return [
            'id' => $id,
            'resourceType' => $resourceType,
            'linkType' => $type,
            'canonicalId' => $canonicalId,
            'urn' => null,
        ];
    }

    protected function redirectToken(UrlParts $url): string
    {
        return $url->last();
    }

    /** @return array{?string, ?string} Identifier and canonical content ID. */
    abstract protected function directIdentity(UrlParts $url, string $category): array;
}
