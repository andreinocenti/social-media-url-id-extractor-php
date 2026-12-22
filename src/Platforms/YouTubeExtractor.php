<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class YouTubeExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    private const SHORTS_PATTERN = '~^(?:https?://)?(?:www\.|m\.)?youtube(?:-nocookie)?\.com/shorts/([A-Za-z0-9_-]+)/?(?:[?#].*)?$~i';

    protected function publicationIdentity(PlatformsCategoriesEnum $category, string $id, array $matches): array
    {
        // These embed routes select a collection or a channel's current stream.
        if (in_array($matches['embed'] ?? null, ['videoseries', 'live_stream'], true)) {
            return [null, null];
        }

        return parent::publicationIdentity($category, $id, $matches);
    }

    protected function extractQueryId(string $url, PlatformsCategoriesEnum $resourceType): ?string
    {
        $parameter = match ($resourceType->value) {
            'video' => 'v',
            'playlist' => 'list',
            default => null,
        };
        if ($parameter === null) {
            return null;
        }

        $route = $parameter === 'list' ? '(?:playlist|watch)' : 'watch';
        $matchesRoute = preg_match("~^(?:https?://)?(?:www\.|m\.|music\.)?youtube\.com/{$route}/?\?~i", $url);
        if (!$matchesRoute && ($parameter !== 'list' || !$this->matchesVideoPath($url))) {
            return null;
        }

        $id = $this->queryParameter($url, $parameter);
        return preg_match('~^[A-Za-z0-9_-]+\z~', $id ?? '') ? $id : null;
    }

    // An explicit PLAYLIST request can also target a video URL carrying a list parameter.
    private function matchesVideoPath(string $url): bool
    {
        foreach ($this->getPatterns(PlatformsCategoriesEnum::VIDEO) as $pattern) {
            if (preg_match($pattern, $url)) {
                return true;
            }
        }

        return false;
    }

    protected function getPatterns(PlatformsCategoriesEnum $resourceType): array
    {
        switch ($resourceType) {
            case PlatformsCategoriesEnum::SHORTS:
                return [self::SHORTS_PATTERN];

            case PlatformsCategoriesEnum::VIDEO:
                return [
                    '~^(?:https?://)?(?:www\.|m\.)?youtube\.com/live/([A-Za-z0-9_-]+)/?(?:[?#].*)?$~i',
                    // youtu.be curto
                    "~^(?:https?://)?youtu\.be/([A-Za-z0-9_-]+)(?:/)?(?:[&?#].*)?$~i",
                    // embed (inclui nocookie)
                    "~^(?:https?://)?(?:www\.|m\.)?youtube(?:-nocookie)?\.com/embed/(?<embed>[A-Za-z0-9_-]+)(?:/)?(?:[&?#].*)?$~i",
                    self::SHORTS_PATTERN,
                ];

            case PlatformsCategoriesEnum::CHANNEL:
                $tab = '(?:/(?:featured|videos|shorts|streams|about|community|playlists))?';
                $suffix = '/?(?:[&?#].*)?$';
                return [
                    // /channel/UC...
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/channel/([A-Za-z0-9_-]+){$suffix}~i",

                    // /@handle (+ tabs comuns); CAPTURA COM O '@'
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/(@[A-Za-z0-9._-]+){$tab}{$suffix}~i",

                    // /c/CustomName — trate como CHANNEL (além de CUSTOM, se quiser manter)
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/c/([A-Za-z0-9_-]+){$suffix}~i",

                    // custom root: /nome (+ tabs), evita rotas reservadas e @
                    "~^(?:https?://)?(?:www\.|m\.)?youtube\.com/"
                        . "(?!(?:watch|playlist|shorts|live|channel|user|c|feed|results|account|about|premium|upload|signin|redirect|embed|t|@)(?:/|\\?|#|$))"
                        . "([A-Za-z0-9_-]+){$tab}{$suffix}~i",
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

            default:
                return [];
        }
    }
}
