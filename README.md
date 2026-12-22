# Social Media URL ID Extractor

Extract IDs from Instagram, Facebook, X (Twitter), YouTube, TikTok and LinkedIn URLs in PHP 8.1 or later. Extraction runs offline and preserves the original URL, letter case and leading zeros. IDs are strings, including numbers larger than a PHP integer.

## Installation

```bash
composer require andreinocenti/social-media-url-id-extractor-php
```

## Basic usage

```php
use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;

$extractor = new SocialMediaUrlIdExtractor();
$result = $extractor->extract('https://www.youtube.com/shorts/Abc123Xyz12?feature=share');

echo $result->id;           // Abc123Xyz12
echo $result->provider;     // Youtube
echo $result->resourceType; // shorts
```

The result also includes the original `url` and an optional `urn`. Unsupported providers or categories throw `Exception`. A URL that does not match its assigned category throws `InvalidArgumentException`.

## Query parameters

For Facebook and YouTube, extraction uses the first occurrence of the exact parameter name and ignores the fragment. For example, `watch?V=Tracking&v=ActualVideo` returns `ActualVideo`. If the exact name is absent, the first case-insensitive match is used for compatibility. The validator must recognize the URL before these rules apply.

## LinkedIn publication IDs

```php
$result = $extractor->extract('https://br.linkedin.com/posts/example_update-activity-1234567890123456789-AbCD');

echo $result->id;  // 1234567890123456789
echo $result->urn; // urn:li:activity:1234567890123456789
```

Use `urn` to compare LinkedIn publications across feed, embed and post URLs. The namespaces `activity`, `share` and `ugcPost` can contain the same numeric ID and still identify different resources.

Explicit feed and embed URNs accept numeric IDs of any length. For `/posts/` URLs, the extractor infers a URN only when the namespace marker is followed by at least 17 digits. This heuristic avoids treating phrases like `market-share-2025` as publication IDs. Otherwise, `id` keeps the legacy value after the last underscore and `urn` is null.

## Short links

```php
$result = $extractor->extract('https://lnkd.in/dExample');

echo $result->resourceType; // short_link
echo $result->id;           // dExample
```

When `resourceType` is `short_link`, `id` contains the redirect token. The destination is unknown. Your application decides whether to follow the redirect. This applies to `lnkd.in`, `t.co`, `fb.watch`, Instagram and Facebook share links, and TikTok's `vm.`, `vt.` and `/t/` links. Consumers that previously treated these as profiles or videos should check `resourceType` before storing a publication ID. A `youtu.be` URL carries the video ID directly and remains a `video`.

## Validator compatibility

The [URL validator](https://github.com/andreinocenti/php-social-media-url-validator/issues/1) supplies the provider and category. Version 1.0.11 supports YouTube Shorts, X `/statuses/`, LinkedIn activity posts and several short links. The following formats require additional classification support from the validator.

| URL format | Returned `resourceType` |
| --- | --- |
| LinkedIn feed URNs for `share` and `ugcPost`, and embedded posts | `post` |
| Instagram `/reels/CODE`, `/user/p/CODE`, `/p/CODE/embed` | `reel` or `post` |
| Facebook `photo.php?fbid=ID`, `fb.com/user/posts/ID` | `post` |
| TikTok `/@user/photo/ID` and `/player/v1/ID` | `post` |
| TikTok `/v/ID.html` | `video` |
| YouTube `/live/ID`, `music.youtube.com/watch?v=ID` | `video` |
| `lnkd.in/p/TOKEN`, Instagram and Facebook `/share/` links, `t.co/TOKEN` | `short_link` |

The constructor accepts an optional `AndreInocenti\SocialMediaUrlValidator\UrlValidator` instance. When the validator exposes `detectLinkType()`, both `short` and `share` produce `short_link` even if the validator also identifies the destination category. A validator can also supply `short_link` directly as the category.
