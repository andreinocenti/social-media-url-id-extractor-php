<?php

namespace AndreInocenti\SocialMediaUrlIdExtractor\Platforms;

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

class LinkedInExtractor extends AbstractExtractor implements PlatformExtractorInterface
{
    protected const REDIRECTS = [
        ['~^(?i:(?:https?://)?lnkd\.in)/(?!p(?:[/?#]|$))(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~', 'short', 'profile'],
        ['~^(?i:(?:https?://)?lnkd\.in)/p/(?<token>[A-Za-z0-9_-]+)/?(?:[?#].*)?$~', 'share', 'post'],
    ];

    protected function idFromMatches(array $matches): string
    {
        // Post patterns also capture the full slug or URN namespace before the legacy ID.
        return $matches['id'] ?? parent::idFromMatches($matches);
    }

    protected function publicationIdentity(PlatformsCategoriesEnum $category, string $id, array $matches): array
    {
        if (isset($matches['post'])) {
            // Infer the URN independently of the legacy ID, even if the suffix contains underscores.
            if (!preg_match('~^.+_(?:.+-)?(activity|share|ugcPost)-([0-9]{17,})(?:-[a-z0-9_-]+)?\z~i', $matches['post'], $parts)) {
                return [null, null];
            }
            [, $namespace, $id] = $parts;
        } elseif (isset($matches['namespace'])) {
            $namespace = $matches['namespace'];
        } else {
            return [null, null];
        }

        $namespace = strtolower($namespace);
        $namespace = $namespace === 'ugcpost' ? 'ugcPost' : $namespace;

        return [$id, "urn:li:{$namespace}:{$id}"];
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

        switch ($resourceType->value) {
            case 'user':
            case 'profile':
                return [
                    // /in/{slug} [+ opcional /pt, /de, /pt-br...]
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/in/{$seg}{$localeOpt}{$suffix}~iu",
                    // /pub/{slug} (legado)
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/pub/{$seg}{$localeOpt}{$suffix}~iu",
                ];

            case 'company':
                return [
                    // company | showcase | school (todas tratadas como "empresa/página")
                    // aceita abas comuns e também /admin e /admin/updates
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/(?:company|showcase|school)/{$seg}"
                        . "(?:/(?:about|people|posts|jobs|life|updates|insights|events|services|admin)"
                        . "(?:/{$seg})?)?{$suffix}~iu",
                ];

            case 'group':
                return [
                    // /groups/{id}/  — aceita qualquer subdomínio (www, br, pt…), barra/qs/fragmento opcionais
                    "~^(?:https?://)?(?:[\\w-]+\\.)?linkedin\\.com/groups/(\\d+){$suffix}~i",
                ];

            case 'post':
            case 'activity':
                $host = '^(?:https?://)?(?:[\w-]+\.)?linkedin\.com';
                $namespace = '(?<namespace>activity|share|ugcPost)';
                return [
                    "~{$host}/(?:embed/)?feed/update/urn:li:{$namespace}:(?<id>[0-9]+){$suffix}~i",
                    // Keep the v1 ID after the last underscore and the full segment for URN extraction.
                    "~{$host}/posts/(?<post>[^/?#\s]+_(?<id>[^/?#\s]+)){$suffix}~i",
                ];

            default:
                return [];
        }
    }
}
