<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class InstagramExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    protected const REDIRECTS = [
        ['~^(?:https?://)?(?:www\.)?instagram\.com/share/reel/(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i', 'share', 'reel'],
        ['~^(?:https?://)?(?:www\.)?instagram\.com/share/(?!reel(?:[/?#]|$))(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i', 'share', null],
    ];

    protected function getPatterns(PlatformsCategoriesEnum $resourceType): array
    {
        // barra final opcional + query/fragment opcionais
        $suffix = '\/?(?:[?#].*)?$';

        switch ($resourceType->value) {
            case 'user':
            case 'profile':
                return [
                    // username (perfil) – com ou sem www, com . e _
                    '~^(?:https?://)?(?:www\.)?instagram\.com/(?!(?:share|reels?)(?:[/?#]|$))([A-Za-z0-9._]+)/?(?:[?#].*)?$~i',
                ];

            case 'post':
                return [
                    '~^(?:https?://)?(?:www\.)?instagram\.com/(?:[A-Za-z0-9._]+/)?p/([A-Za-z0-9_-]+)(?:/embed)?/?(?:[?#].*)?$~i',
                ];

            case 'reel':
                return [
                    '~^(?:https?://)?(?:www\.)?instagram\.com/reels?/([A-Za-z0-9_-]+)/?(?:[?#].*)?$~i',
                ];

            case 'igtv':
                return [
                    // /tv/{id}
                    "/^(?:https?:\/\/)?(?:www\.)?instagram\.com\/tv\/([A-Za-z0-9_-]+)" . $suffix . "/i",
                ];

            case 'story':
                return [
                    // /stories/{username}/{storyId}  → captura SOMENTE {storyId}
                    "/^(?:https?:\/\/)?(?:www\.)?instagram\.com\/stories\/(?:[A-Za-z0-9._]+)\/([A-Za-z0-9_-]+)" . $suffix . "/i",
                    // /stories/highlights/{highlightId}
                    "/^(?:https?:\/\/)?(?:www\.)?instagram\.com\/stories\/highlights\/([0-9]+)" . $suffix . "/i",
                ];

            default:
                return [];
        }
    }
}
