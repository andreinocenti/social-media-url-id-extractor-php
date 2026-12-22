<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor;

use AndreInocenti\SocialMediaUrlIdExtractor\Dto\SocialMediaUrlIdExtractorDto;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\FacebookExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\InstagramExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\LinkedInExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\TikTokExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\XExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\YouTubeExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

class SocialMediaUrlIdExtractor
{
    public function __construct(private readonly UrlValidator $validator = new UrlValidator())
    {
    }

    /** @throws \Exception When the URL is unsupported or has no extractable ID. */
    public function extract(string $url): ?SocialMediaUrlIdExtractorDto
    {
        $provider = PlatformsEnum::tryFrom($this->validator->detectSocialMedia($url) ?? '');
        $extractor = match ($provider) {
            PlatformsEnum::INSTAGRAM => new InstagramExtractor(),
            PlatformsEnum::FACEBOOK => new FacebookExtractor(),
            PlatformsEnum::YOUTUBE => new YouTubeExtractor(),
            PlatformsEnum::X => new XExtractor(),
            PlatformsEnum::TIKTOK => new TikTokExtractor(),
            PlatformsEnum::LINKEDIN => new LinkedInExtractor(),
            default => throw new \Exception("Provider (Social Media) is not supported ", 1),
        };

        // A share can have a known content category but only expose a redirect token.
        $linkType = method_exists($this->validator, 'detectLinkType')
            ? $this->validator->detectLinkType($url)
            : null;
        $resourceType = match ($linkType) {
            'share', 'short' => 'short_link',
            default => $this->validator->detectSocialMediaCategory($url),
        };
        if (!$resourceType) {
            throw new \Exception("Social Media resource type is not supported ", 1);
        }

        $identity = $extractor->extractIdentity($url, $resourceType);

        return new SocialMediaUrlIdExtractorDto(
            url: $url,
            id: $identity['id'],
            provider: $provider->value,
            resourceType: $identity['resourceType'],
            urn: $identity['urn'],
        );
    }
}
