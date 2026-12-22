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
echo $result->canonicalId;  // Abc123Xyz12
echo $result->linkType;     // direct
```

Unsupported providers or categories throw `Exception`. A URL that does not match its assigned category throws `InvalidArgumentException`.

## Result fields and 1.x compatibility

`extract()` returns a `SocialMediaUrlIdExtractorDto`. Existing code can keep reading `url`, `id`, `provider` and `resourceType` and using the four-argument constructor. The three new optional constructor arguments default to `null`.

| Field | Meaning |
| --- | --- |
| `url` | Original URL, including query and fragment. |
| `id` | The 1.x identifier. Depending on the URL, this can be a content ID, handle, slug or redirect token. |
| `provider` | Platform name, such as `LinkedIn` or `Youtube`. |
| `resourceType` | Resource category, such as `post`, `profile` or `video`. Can be `null` for a redirect with no known category. |
| `urn` | Full LinkedIn publication URN when available, otherwise `null`. |
| `canonicalId` | Content ID as a string. Usually matches `id` for direct content links. It is `null` for redirects, profiles, channels and posts without an identifiable content ID. |
| `linkType` | `direct`, `short` or `share` for extracted URLs. Use this field to detect redirects. |

`json_encode($result)` includes the three new keys even when their values are `null`. If a consumer requires exactly the original four keys, select them before encoding.

```php
$legacy = array_intersect_key((array) $result, array_flip(['url', 'id', 'provider', 'resourceType']));
$json = json_encode($legacy, JSON_THROW_ON_ERROR);
```

### Upgrading from 1.0.x

If you store DTOs with PHP's `serialize()`, refresh cached objects and session entries before reading the new fields. Drain queues containing old DTOs before deploying workers that read those fields, or rebuild the DTOs from their original URLs. PHP's `unserialize()` leaves properties missing from the stored object uninitialized. Reading them directly raises an `Error`. The four original properties remain accessible.

Some Facebook URLs previously returned a PHP filename as the ID. The extractor now handles these cases as follows.

| Facebook URL | Result after upgrading |
| --- | --- |
| `profile.php?ref=1&id=00456` | Profile ID `00456`, preserving leading zeros. |
| `profile.php?id=abc` | Rejected because the supplied profile ID is invalid. |
| `photo.php?fbid=12345` | Post ID `12345` when the validator classifies the URL as a post. |
| `video.php?ref=1&v=234` | Video ID `234` when the validator classifies the URL as a video. |

Validator 1.0.11 classifies the last two examples as profiles, so `extract()` throws `InvalidArgumentException` for them. Upgrade the validator alongside the extractor to a release that recognizes these routes before relying on them.

## Query parameters

For Facebook and YouTube, extraction uses the first occurrence of the exact parameter name and ignores the fragment. For example, `watch?V=Tracking&v=ActualVideo` returns `ActualVideo`. If the exact name is absent, the first case-insensitive match is used for compatibility. The public `extract()` method requires the validator to recognize the URL first.

Separate parameters with `&`. A second `?` in `watch?v=ABC123?si=xyz` becomes part of the value and causes the video ID to be rejected.

### YouTube playlists

For a URL that includes `list`, `extract()` follows the validator's category. To request the playlist ID explicitly, use `YouTubeExtractor::extractId()`. This works for `/playlist`, `/watch`, `youtu.be`, `/embed`, `/shorts`, `/live` and supported channel and user URLs. The extractor accepts a single trailing slash in a YouTube `v` or `list` value and strips it from the ID.

Playlist embeds such as `/embed?listType=playlist&list=PL123` work with or without a video ID on both `youtube.com` and `youtube-nocookie.com`. The explicit playlist request accepts an omitted `listType` or `listType=playlist`. Other values such as `user_uploads` and `search` give `list` a different meaning and are rejected.

```php
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\YouTubeExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

$url = 'https://youtu.be/Abc123Xyz12?list=PL123';
echo $extractor->extract($url)->id; // Abc123Xyz12
echo (new YouTubeExtractor())->extractId($url, PlatformsCategoriesEnum::PLAYLIST); // PL123
```

When the validator reports `video` for `/embed/videoseries?list=PL123` or `/embed/live_stream?channel=UC123`, the 1.x `id` remains `videoseries` or `live_stream`. Neither URL identifies a specific video, so `canonicalId` is `null`. Skip these results when deduplicating videos by canonical ID. You can still request the playlist ID explicitly for `videoseries`.

## LinkedIn publication IDs

```php
$result = $extractor->extract('https://br.linkedin.com/posts/example_update-activity-1234567890123456789-AbCD');

echo $result->id;           // update-activity-1234567890123456789-AbCD
echo $result->canonicalId;  // 1234567890123456789
echo $result->urn;          // urn:li:activity:1234567890123456789
echo $result->resourceType; // post
echo $result->linkType;     // direct
```

Use `urn` to compare LinkedIn publications across feed, embed and post URLs. The namespaces `activity`, `share` and `ugcPost` can contain the same numeric ID and still identify different resources.

For `/posts/` URLs, `id` keeps the text after the last underscore. The extractor examines the full path segment for a namespace marker followed by at least 17 digits. This heuristic leaves `canonicalId` and `urn` null for descriptive slugs such as `market-share-2025`.

For feed and embed URLs with an explicit URN, `id` and `canonicalId` both contain the numeric part as a string, regardless of length. A URL containing `urn:li:share:123` is a direct link.

## Short and share links

```php
$result = $extractor->extract('https://lnkd.in/dExample');

echo $result->resourceType; // profile
echo $result->id;           // dExample
echo $result->linkType;     // short
// $result->canonicalId and $result->urn are null.
```

For `short` and `share` links, `id` holds the redirect token. The extractor does not follow redirects, so `canonicalId` and `urn` stay null. A legacy category such as `profile` for `lnkd.in` cannot confirm the destination. A `youtu.be` URL carries the video ID directly.

The table shows the results when the installed validator recognizes each format. Support for individual share routes varies by validator version.

| URL format | `linkType` | `resourceType` |
| --- | --- | --- |
| `lnkd.in/TOKEN` | `short` | `profile` |
| `fb.watch/TOKEN`, TikTok `vm.`, `vt.` and `/t/` links | `short` | `video` |
| `t.co/TOKEN` | `short` | `null` |
| `lnkd.in/p/TOKEN`, Facebook `/share/p/TOKEN` | `share` | `post` |
| Instagram `/share/reel/TOKEN`, Facebook `/share/r/TOKEN` | `share` | `reel` |
| Facebook `/share/v/TOKEN` | `share` | `video` |
| Instagram or Facebook `/share/TOKEN` | `share` | `null` |
| `youtu.be/ID` | `direct` | `video` |

## Validator compatibility

The [URL validator](https://github.com/andreinocenti/php-social-media-url-validator/issues/1) supplies the provider and category. The extractor supports the validator's 1.x series. Available categories depend on the installed version. For example, the `PLAYLIST` enum case was added in 1.0.4, `STORY` in 1.0.8 and `GROUP` in 1.0.11.

Version 1.0.11 supports YouTube Shorts, X `/statuses/`, LinkedIn activity posts and several short links. The following formats require additional classification support from the validator.

| URL format | Returned `resourceType` |
| --- | --- |
| LinkedIn feed URNs for `share` and `ugcPost`, and embedded posts | `post` |
| Instagram `/reels/CODE`, `/user/p/CODE`, `/p/CODE/embed` | `reel` or `post` |
| Facebook `photo.php?fbid=ID`, `fb.com/user/posts/ID` | `post` |
| TikTok `/@user/photo/ID` and `/player/v1/ID` | `post` |
| TikTok `/v/ID.html` | `video` |
| YouTube `/live/ID`, `music.youtube.com/watch?v=ID` | `video` |
| `lnkd.in/p/TOKEN`, Instagram and Facebook `/share/` links, `t.co/TOKEN` | See the short and share links table above |

The extractor constructor accepts an optional `AndreInocenti\SocialMediaUrlValidator\UrlValidator` instance. The extractor supports validators that expose `detectLinkType()` or supply `short_link` as a category. It reports redirects through `linkType` and preserves the 1.x categories for previously supported short links.

Classification alone does not guarantee an ID. For example, a validator can recognize Facebook `video.php` as a video, but extraction still requires a valid `v` parameter.
