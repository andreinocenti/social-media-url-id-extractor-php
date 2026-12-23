<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor;

use AndreInocenti\SocialMediaUrlIdExtractor\Dto\SocialMediaUrlIdExtractorDto;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\BlueskyExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\ExtendedTikTokExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\FacebookExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\InstagramExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\KwaiExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\LinkedInExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\RedditExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\ThreadsExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\TikTokExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\TwitchExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\XExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\YouTubeExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\ExtendedPlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;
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
        $name = $validator->detectSocialMedia($url) ?? '';
        $extractor = null;
        if ($validator instanceof ExtendedUrlValidator) {
            $extractor = match (ExtendedPlatformsEnum::tryFrom($name)) {
                ExtendedPlatformsEnum::KWAI => new KwaiExtractor(),
                ExtendedPlatformsEnum::TWITCH => new TwitchExtractor(),
                ExtendedPlatformsEnum::BLUESKY => new BlueskyExtractor(),
                ExtendedPlatformsEnum::THREADS => new ThreadsExtractor(),
                ExtendedPlatformsEnum::REDDIT => new RedditExtractor(),
                ExtendedPlatformsEnum::TIKTOK => new ExtendedTikTokExtractor(),
                default => null,
            };
        }

        $extractor ??= match (PlatformsEnum::tryFrom($name)) {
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

        if ($extractor instanceof ExtendedTikTokExtractor
            && $validator::class !== ExtendedUrlValidator::class
            && self::usesLegacyTikTokCategory($url, $category, $linkType)) {
            $extractor = new TikTokExtractor();
        }

        $identity = $extractor->extractIdentity($url, $category, $linkType);

        return new SocialMediaUrlIdExtractorDto(
            url: $url,
            id: $identity['id'],
            provider: $name,
            resourceType: $identity['resourceType'],
            urn: $identity['urn'],
            canonicalId: $identity['canonicalId'],
            linkType: $identity['linkType'],
        );
    }

    private static function usesLegacyTikTokCategory(string $url, ?string $category, ?string $linkType): bool
    {
        // Only routes recognized by the original validator can use the 1.1 category rules.
        $native = new UrlValidator();
        $nativeCategory = $native->tiktokCategory($url);
        if ($nativeCategory === null || $nativeCategory === $category) {
            return false;
        }

        $nativeType = $native->detectLinkType($url);
        if ($linkType !== null && $linkType !== $nativeType) {
            return false;
        }

        return match ($nativeType) {
            'short' => $linkType === 'short' || $category === 'short_link',
            // TikTokExtractor accepts "video" for a player ID and rejects photo posts.
            'direct' => ($nativeCategory === 'profile' && $category === 'user')
                || ($nativeCategory === 'post' && $category === 'video'),
            default => false,
        };
    }
}
