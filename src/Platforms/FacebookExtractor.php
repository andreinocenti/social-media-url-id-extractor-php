<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class FacebookExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    private const HOST = '(?:[\w-]+\.)?facebook\.com';

    protected const REDIRECTS = [
        ['~^(?:https?://)?fb\.watch/(?<token>[A-Za-z0-9_-]+)/?(?:[?#&].*)?$~i', 'short', 'video'],
        ['~^(?:https?://)?' . self::HOST . '/share/p/(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i', 'share', 'post'],
        ['~^(?:https?://)?' . self::HOST . '/share/r/(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i', 'share', 'reel'],
        ['~^(?:https?://)?' . self::HOST . '/share/v/(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i', 'share', 'video'],
        ['~^(?:https?://)?' . self::HOST . '/share/(?![prv](?:[/?#]|$))(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~i', 'share', null],
    ];

    protected function extractQueryId(string $url, PlatformsCategoriesEnum $resourceType): ?string
    {
        $routes = match ($resourceType) {
            PlatformsCategoriesEnum::PROFILE, PlatformsCategoriesEnum::USER, PlatformsCategoriesEnum::PAGE => 'profile\.php',
            PlatformsCategoriesEnum::POST => 'photo\.php|story\.php',
            PlatformsCategoriesEnum::VIDEO => 'video\.php|watch',
            default => null,
        };
        if ($routes === null || !preg_match('~^(?:https?://)?' . self::HOST . "/({$routes})/?(?:[?#]|$)~i", $url, $matches)) {
            return null;
        }

        $path = strtolower($matches[1]);
        if ($path === 'profile.php') {
            $id = $this->queryParameter($url, 'id');
            return $id === null ? $matches[1] : $this->legacyNumericId($id);
        }

        if ($resourceType === PlatformsCategoriesEnum::POST) {
            if ($path === 'story.php' && $this->legacyNumericId($this->queryParameter($url, 'id')) === null) {
                return null;
            }

            $id = $this->queryParameter($url, $path === 'photo.php' ? 'fbid' : 'story_fbid');
            return preg_match('~^[0-9]+\z~', $id ?? '') ? $id : null;
        }

        $id = $this->queryParameter($url, 'v');
        if ($path === 'video.php') {
            return $this->legacyNumericId($id);
        }

        return preg_match('~^([A-Za-z0-9]+)/?\z~', $id ?? '', $matches) ? $matches[1] : null;
    }

    // Older Facebook URLs can contain a trailing slash in the query value.
    private function legacyNumericId(?string $value): ?string
    {
        return preg_match('~^([0-9]+)/?\z~', $value ?? '', $matches) ? $matches[1] : null;
    }

    protected function getPatterns(PlatformsCategoriesEnum $resourceType): array
    {
        // Sufixo: barra final opcional + query/fragment opcionais (inclui &, #)
        $suffix = '(?:/)?(?:[?#&].*)?$';
        // Aceita qualquer subdomínio: www., m., mbasic., pt-br., web., etc.
        $host   = self::HOST;
        // Slug: letras/dígitos unicode, ., _, -, ou %HH
        $slug   = '(?:%[0-9A-Fa-f]{2}|[\\p{L}\\p{N}._-])+';

        switch ($resourceType) {
            case PlatformsCategoriesEnum::USER:
            case PlatformsCategoriesEnum::PROFILE:
            case PlatformsCategoriesEnum::PAGE:
                return [
                    // people/{Nome}/{ID}  -> ID
                    "~^(?:https?://)?{$host}/people/{$slug}/(\\d+){$suffix}~iu",

                    // pages/{Nome}/{ID}  -> ID
                    "~^(?:https?://)?{$host}/pages/{$slug}/(\\d+){$suffix}~iu",
                    // pages/{Nome}       -> Nome
                    "~^(?:https?://)?{$host}/pages/({$slug}){$suffix}~iu",

                    // pages/category/{QualquerCoisa}/{slug}/(posts/)? -> slug
                    "~^(?:https?://)?{$host}/pages/category/[^/]+/({$slug})(?:/posts/?)?{$suffix}~iu",

                    // /pg/{slug} -> slug (versão mobile/legacy de Pages)
                    "~^(?:https?://)?{$host}/pg/({$slug}){$suffix}~iu",

                    // /groups/{id|vanity} -> id ou vanity (teu dataset usa ambos)
                    "~^(?:https?://)?{$host}/groups/({$slug}){$suffix}~iu",

                    // /login/{slug} e /gaming/{slug} -> slug
                    "~^(?:https?://)?{$host}/(?:login|gaming)/({$slug}){$suffix}~iu",

                    // Caso específico: /{algo}/instagram -> "instagram"
                    "~^(?:https?://)?{$host}/[^/?#]+/(instagram){$suffix}~iu",

                    // Vanity raiz (com subpáginas simples tipo /about, /posts, /photos, /videos…)
                    "~^(?:https?://)?{$host}/"
                        . "(?!(?:posts|videos|watch|reel|share|groups|story\\.php|photo\\.php|video\\.php|events|help|gaming|marketplace|messages|notifications|settings|home|plugins|privacy|policies|legal|people|pages|places|permalink|profile\\.php)"
                        . "(?:/|$|[?#&]))"
                        . "({$slug})"
                        . "(?:/(?:about|posts|photos|videos|events|services|community|reviews|notes)(?:/)?(?:[?#&].*)?)?{$suffix}~iu",
                ];

            case PlatformsCategoriesEnum::POST:
                return [
                    // /{page}/posts/{id|pfbid...}
                    "~^(?:https?://)?(?:{$host}|(?:www\.)?fb\.com)/[^/?#\s]+/posts/([A-Za-z0-9_-]+){$suffix}~i",
                    // groups/{gid}/(posts|permalink)/{pid}
                    "~^(?:https?://)?{$host}/groups/\\d+/(?:posts|permalink)/([A-Za-z0-9_-]+){$suffix}~i",
                ];

            case PlatformsCategoriesEnum::VIDEO:
                return [
                    // /{page}/videos/{id}
                    "~^(?:https?://)?{$host}/[^/?#\s]+/videos/(\\d+){$suffix}~i",
                    // reel/{id}
                    "~^(?:https?://)?{$host}/reel/([A-Za-z0-9]+){$suffix}~i",
                ];

            default:
                return [];
        }
    }
}
