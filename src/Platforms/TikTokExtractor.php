<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class TikTokExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    protected const SHORT_LINK_PATTERNS = [
        '~^(?:https?://)?(?:(?:vm|vt)\.tiktok\.com|(?:www\.)?tiktok\.com/t)/(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i',
    ];

    protected function getPatterns(PlatformsCategoriesEnum $resourceType): array
    {
        // barra final opcional + query/fragment opcionais
        $suffix = '/?(?:[?#].*)?$';
        $player = "~^(?:https?://)?(?:www\.|m\.)?tiktok\.com/player/v1/([0-9]+){$suffix}~i";

        switch ($resourceType) {
            case PlatformsCategoriesEnum::POST:
                return [
                    "~^(?:https?://)?(?:www\.|m\.)?tiktok\.com/@[A-Za-z0-9._]+/photo/([0-9]+){$suffix}~i",
                    $player,
                ];

            case PlatformsCategoriesEnum::VIDEO:
                return [
                    // Canônico: /@user/video/{id}
                    "~^(?:https?://)?(?:www\.|m\.)?tiktok\.com/@[^/?#\s]+/video/([0-9A-Za-z_-]+){$suffix}~i",
                    $player,
                    "~^(?:https?://)?(?:www\.|m\.)?tiktok\.com/v/([0-9]+)\.html{$suffix}~i",
                    ...self::SHORT_LINK_PATTERNS,

                    // Embeds: /embed/{id} e /embed/v2/{id}
                    "~^(?:https?://)?(?:www\\.)?tiktok\\.com/embed/(?:v2/)?([0-9]+)" . $suffix . "~i",
                ];

            case PlatformsCategoriesEnum::USER:
            case PlatformsCategoriesEnum::PROFILE:
                return [
                    "~^(?:https?://)?(?:www\\.)?tiktok\\.com/@([A-Za-z0-9._]+)" . $suffix . "~i",
                ];

            default:
                return [];
        }
    }
}
