<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class YouTubeExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    private const SHORTS_PATTERN = '~^(?:https?://)?(?:www\.|m\.)?youtube(?:-nocookie)?\.com/shorts/([A-Za-z0-9_-]+)/?(?:[?#].*)?$~i';

    protected function getPatterns(PlatformsCategoriesEnum $resourceType): array
    {
        switch ($resourceType) {
            case PlatformsCategoriesEnum::SHORTS:
                return [self::SHORTS_PATTERN];

            case PlatformsCategoriesEnum::VIDEO:
                return [
                    // The v parameter can appear anywhere in the query.
                    '~^(?:https?://)?(?:www\.|m\.|music\.)?youtube\.com/watch/?\?(?:[^&#]*&)*?v=([A-Za-z0-9_-]+)(?:[&#].*)?$~i',
                    '~^(?:https?://)?(?:www\.|m\.)?youtube\.com/live/([A-Za-z0-9_-]+)/?(?:[?#].*)?$~i',
                    // youtu.be curto
                    "~^(?:https?://)?youtu\.be/([A-Za-z0-9_-]+)(?:/)?(?:[&?#].*)?$~i",
                    // embed (inclui nocookie)
                    "~^(?:https?://)?(?:www\.|m\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]+)(?:/)?(?:[&?#].*)?$~i",
                    self::SHORTS_PATTERN,
                ];

            case PlatformsCategoriesEnum::CHANNEL:
                return [
                    // /channel/UC...
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/channel/([A-Za-z0-9_-]+)(?:/)?(?:[&?].*)?$~i",

                    // /@handle (+ tabs comuns); CAPTURA COM O '@'
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/(@[A-Za-z0-9._-]+)(?:/(?:featured|videos|streams|about|community|playlists))?/?(?:[&?].*)?$~i",

                    // /c/CustomName — trate como CHANNEL (além de CUSTOM, se quiser manter)
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/c/([A-Za-z0-9_-]+)(?:/)?(?:[&?].*)?$~i",

                    // custom root: /nome (+ tabs), evita rotas reservadas e @
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/"
                        . "(?!(?:watch|playlist|shorts|live|channel|user|c|feed|results|account|about|premium|upload|signin|redirect|embed|t|@)(?:/|\\?|#|$))"
                        . "([A-Za-z0-9_-]+)"
                        . "(?:/(?:featured|videos|streams|about|community|playlists))?/?(?:[&?].*)?$~i",
                ];

            case PlatformsCategoriesEnum::USER:
                return [
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/user/([A-Za-z0-9_-]+)(?:/)?(?:[&?].*)?$~i",
                ];

            case PlatformsCategoriesEnum::CUSTOM:
                return [
                    // Mantemos também aqui se alguém chamar explicitamente CUSTOM
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/c/([A-Za-z0-9_-]+)(?:/)?(?:[&?].*)?$~i",
                ];

            case PlatformsCategoriesEnum::PLAYLIST:
                return [
                    "~[?&]list=([A-Za-z0-9_-]+)(?:[&?].*)?$~i",
                ];

            default:
                return [];
        }
    }
}
