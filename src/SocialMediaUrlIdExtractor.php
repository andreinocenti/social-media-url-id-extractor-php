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
    public function __construct(private readonly ?UrlValidator $validator = null)
    {
    }

    /** @throws \Exception When the URL is unsupported or has no extractable ID. */
    public function extract(string $url): ?SocialMediaUrlIdExtractorDto
    {
        // A subclass written for 1.0 may have its own constructor without a parent call.
        $validator = $this->validator ?? new UrlValidator();
        $provider = PlatformsEnum::tryFrom($validator->detectSocialMedia($url) ?? '');
        $extractor = match ($provider) {
            PlatformsEnum::INSTAGRAM => new InstagramExtractor(),
            PlatformsEnum::FACEBOOK => new FacebookExtractor(),
            PlatformsEnum::YOUTUBE => new YouTubeExtractor(),
            PlatformsEnum::X => new XExtractor(),
            PlatformsEnum::TIKTOK => new TikTokExtractor(),
            PlatformsEnum::LINKEDIN => new LinkedInExtractor(),
            default => throw new \Exception("Provider (Social Media) is not supported ", 1),
        };

        $category = $validator->detectSocialMediaCategory($url);
        $linkType = method_exists($validator, 'detectLinkType')
            ? $validator->detectLinkType($url)
            : null;
        $identity = $extractor->extractIdentity($url, $category, $linkType);

        return new SocialMediaUrlIdExtractorDto(
            url: $url,
            id: $identity['id'],
            provider: $provider->value,
            resourceType: $identity['resourceType'],
            urn: $identity['urn'],
            canonicalId: $identity['canonicalId'],
            linkType: $identity['linkType'],
        );
    }
}
