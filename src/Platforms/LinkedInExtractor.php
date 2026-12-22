<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class LinkedInExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    protected const SHORT_LINK_PATTERNS = [
        '~^(?i:(?:https?://)?lnkd\.in)/(?:p/|(?!p(?:[/?#]|$)))(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~',
    ];

    protected function getUrn(array $matches): ?string
    {
        if (!isset($matches['namespace'])) {
            return null;
        }

        $namespace = strtolower($matches['namespace']);
        $namespace = $namespace === 'ugcpost' ? 'ugcPost' : $namespace;

        return "urn:li:{$namespace}:{$matches['id']}";
    }

    protected function getPatterns(PlatformsCategoriesEnum $resourceType): array
    {
        // barra final opcional + query/fragment opcionais
        $suffix = '/?(?:[?#].*)?$';

        // aceita %HH, letras/dígitos unicode, ponto, sublinhado, hífen, apóstrofo e ampersand
        // (precisa do modificador 'u')
        $seg = '((?:%[0-9A-Fa-f]{2}|[\p{L}\p{N}._\'&-])+)';

        // sufixo de idioma opcional em perfis: /pt, /de, /pt-br, etc.
        $localeOpt = '(?:/[a-z]{2}(?:-[a-z]{2})?)?';

        switch ($resourceType) {
            case PlatformsCategoriesEnum::USER:
            case PlatformsCategoriesEnum::PROFILE:
                return [
                    // /in/{slug} [+ opcional /pt, /de, /pt-br...]
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/in/{$seg}{$localeOpt}{$suffix}~iu",
                    // /pub/{slug} (legado)
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/pub/{$seg}{$localeOpt}{$suffix}~iu",
                    ...self::SHORT_LINK_PATTERNS,
                ];

            case PlatformsCategoriesEnum::COMPANY:
                return [
                    // company | showcase | school (todas tratadas como "empresa/página")
                    // aceita abas comuns e também /admin e /admin/updates
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/(?:company|showcase|school)/{$seg}"
                        . "(?:/(?:about|people|posts|jobs|life|updates|insights|events|services|admin)"
                        . "(?:/{$seg})?)?{$suffix}~iu",
                ];

            case PlatformsCategoriesEnum::GROUP:
                return [
                    // /groups/{id}/  — aceita qualquer subdomínio (www, br, pt…), barra/qs/fragmento opcionais
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/groups/(\\d+){$suffix}~i",
                ];

            case PlatformsCategoriesEnum::POST:
            case PlatformsCategoriesEnum::ACTIVITY:
                $host = '^(?:https?://)?(?:[\w-]+\.)?linkedin\.com';
                $namespace = '(?<namespace>activity|share|ugcPost)';
                return [
                    "~{$host}/(?:embed/)?feed/update/urn:li:{$namespace}:(?<id>[0-9]+){$suffix}~i",
                    // Short numbers in descriptive slugs can be years or counts, e.g. market-share-2025.
                    "~{$host}/posts/[^/?#\s]+_(?:[^/?#\s]+-)?{$namespace}-(?<id>[0-9]{17,})(?:-[a-z0-9_-]+)?{$suffix}~i",
                    // Preserve the legacy ID after the last underscore.
                    "~{$host}/posts/[^/?#\s]+_([^/?#\s]+){$suffix}~i",
                ];

            default:
                return [];
        }
    }
}
