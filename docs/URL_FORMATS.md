# Extended URL formats in 1.2

Use [`SocialMediaUrlIdExtractor` with `ExtendedUrlValidator`](../README.md#enabling-all-11-platforms) to enable these formats. Both packages must be at least version 1.2. The [executable examples](../tests/Fixtures/extendedLinks.php) include the expected IDs and canonical IDs.

## Reading the tables

- Replace placeholders such as `{user}` with a value. HTTP, HTTPS and URLs without a scheme are accepted. One trailing slash, query parameters and a fragment are optional. Hosts and parameter names are case-insensitive. The first matching parameter wins, even if empty.
- The DTO retains the entire input in `url`. IDs preserve case and leading zeros. A handle introduced by `@` or `%40` loses that marker. Percent-encoded Bluesky identifiers are decoded once.
- Links are `direct` unless marked `short` or `share`. Both redirect types return `canonicalId=null`, including numeric TikTok shares. `urn` remains reserved for LinkedIn.
- Direct content usually has `canonicalId=id`. Profiles, channels, groups, chats, listing feeds and streams identified only by username have `canonicalId=null`. The Bluesky and Reddit sections give their special rules. When deduplicating, include the provider and resource type and skip null canonical IDs.

For a known category, the individual extractors implement `PlatformExtractorInterface`. Pass the matching `PlatformsCategoriesEnum` case. Invalid hosts, categories or missing IDs throw `InvalidArgumentException`. Use the service for redirects whose category is `null`.

```php
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\TwitchExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

$id = (new TwitchExtractor())->extractId('player.twitch.tv/?video=v00123', PlatformsCategoriesEnum::VIDEO);
echo $id; // 00123
```

## Kwai

`KwaiExtractor` supports web hosts `kwai.com` and `www.kwai.com`, the mobile host `m.kwai.com`, and the short hosts `k.kwai.com`, `kwai-video.com`, `s.kw.ai` and `kw.ai`. The separate `s.kwai.app` host uses `/s/`.

| Host | Path | Resource | ID |
| --- | --- | --- | --- |
| Web | `/@{user}` | `profile` | User |
| Web | `/@{user}/video/{id}`, `/video/{id}`, `/embed/{id}`, `/search/{term}/video/{id}` | `video` | Video ID |
| Web | `/@{user}/photo/{id}` | `post` | Post ID |
| Web | `/@{user}/playlist/{id}` | `playlist` | Playlist ID |
| Mobile | `/user/@{user}`, `/user/{id}` | `profile` | User or alphanumeric ID |
| Mobile | `/photo/{userId}/{id}`, `/old/photo/{userId}/{id}` | `post` | Last ID |
| Web or short | `/u/@{user}`, `/u/@{user}/{code}` | `profile` · `share` | Code if present, otherwise user |
| Short | `/p/{code}`, `/u/{code}`, `/l/{code}` | `post`, `profile`, `live` respectively · `short` | Code |
| `s.kwai.app` | `/s/{code}` | `null` · `short` | Code |

Content IDs are decimal strings. A mobile photo URL can refer to different media types, so it returns `post`. Examples include a [Kwai playlist](https://www.kwai.com/@TeleKwaiBrasil/playlist/45074491059995286) and a [shared profile](https://visite.museus.gov.br/instituicoes/kwai-brasil/).

## Twitch

`TwitchExtractor` accepts `twitch.tv`, `www.twitch.tv`, `m.twitch.tv` and `go.twitch.tv` for web links. See the [Twitch player](https://dev.twitch.tv/docs/embed/video-and-clips/) and [chat](https://dev.twitch.tv/docs/embed/chat/) documentation.

| Host | Path or parameter | Resource | ID |
| --- | --- | --- | --- |
| Web | `/{user}` with optional `/about`, `/profile`, `/clips`, `/videos` or `/schedule` | `channel` | User |
| Web | `/{user}/videos/{tab}` for `all`, `past-broadcasts`, `highlights` or `uploads` | `channel` | User |
| Web | `/videos/{id}`, `/{user}/schedule?vodID={id}` | `video` | VOD ID |
| Web | `/{user}/v/{id}`, `/{user}/video/{id}`, `/{user}/b/{id}`, `/{user}/c/{id}` | `video` | VOD ID |
| Web | `/{user}/clip/{slug}`, `/clip/{slug}` | `clip` | Slug |
| Web | `/collections/{code}`, `/team/{name}` | `collection`, `group` respectively | Code or team name |
| Web | `/embed/{user}/chat`, `/popout/{user}/chat` | `chat` | User |
| `clips.twitch.tv` | `/{slug}`, `/{user}/{slug}`, `/embed?clip={slug}` | `clip` | Slug |
| `player.twitch.tv` | `/?channel={user}` | `live` | User |
| `player.twitch.tv` | `/?video=v{id}`, `/?video={id}` | `video` | Digits after the optional `v` |
| `player.twitch.tv` | `/?collection={code}` | `collection` | Code |

The player checks `channel`, `video` and `collection` in that order. An invalid higher-priority value rejects the URL. A channel URL alone cannot establish whether the channel is live.

## Bluesky

`BlueskyExtractor` accepts domain handles, including custom domains and Punycode, plus `did:plc` and `did:web` actors. Encoded DID colons are supported. See the [Bluesky routes](https://github.com/bluesky-social/social-app/blob/main/src/routes.ts).

| Host | Path | Resource | ID |
| --- | --- | --- | --- |
| `bsky.app` | `/profile/{actor}` | `profile` | Actor |
| `{user}.bsky.social` | Root | `profile` | Full host |
| `bsky.app` | `/profile/{actor}/post/{key}` | `post` | Key |
| `bsky.app` | `/profile/{actor}/rss` | `feed` | Actor |
| `bsky.app` | `/profile/{actor}/feed/{key}` | `feed` | Key |
| `bsky.app` | `/profile/{actor}/lists/{key}` | `list` | Key |
| `bsky.app` | `/starter-pack/{actor}/{key}`, `/start/{actor}/{key}` | `starter_pack` | Key |
| `bsky.app` | `/starter-pack-short/{code}` | `starter_pack` · `short` | Code |
| `go.bsky.app` | `/{code}` | `starter_pack` · `short` | Code |
| `embed.bsky.app` | `/embed/{did}/app.bsky.feed.post/{key}` | `post` | Key |

Post views ending in `/image`, `/quotes`, `/liked-by`, `/reposted-by` or `/edit-history` retain the post key. A feed's `/liked-by` view retains the feed key.

A [record key](https://atproto.com/specs/record-key) is scoped to the author's repository and collection. With an explicit DID and record key, `canonicalId` is the [AT URI](https://atproto.com/specs/at-uri-scheme) `at://{did}/{collection}/{key}`. Posts use `app.bsky.feed.post`, feeds use `app.bsky.feed.generator`, lists use `app.bsky.graph.list` and starter packs use `app.bsky.graph.starterpack`. Handles can change owners, so handle-based URLs, profiles and RSS feeds have a null canonical ID.

## Threads

`ThreadsExtractor` accepts `threads.com` and `threads.net` with or without `www`. [Meta's embed examples](https://github.com/meta/meta-embeds-for-wordpress#usage) show how the `/t/` path carries the publication shortcode.

| Path | Resource | ID |
| --- | --- | --- |
| `/@{user}` with optional `/replies`, `/reposts` or `/media` | `profile` | User |
| `/@{user}/post/{code}`, `/t/{code}`, `/post/{code}` | `post` | Shortcode |
| Any post path followed by `/media` or `/embed` | `post` | Same shortcode |
| `/share/{code}` | `null` · `share` | Share code |

## Reddit

`RedditExtractor` accepts `reddit.com` and its `www`, `old`, `new`, `np`, `m`, `i`, `sh` and `amp` subdomains. The embed hosts `embed.reddit.com` and `www.redditmedia.com` accept post and comment permalinks. A permalink can start with `/r/{sub}`, `/user/{user}`, `/u/{user}` or no prefix.

| Host | Path | Resource | ID |
| --- | --- | --- | --- |
| Web | `/u/{user}`, `/user/{user}` with optional `/overview`, `/submitted`, `/posts` or `/comments` | `profile` | User |
| Web | `/r/{sub}` | `group` | Subreddit |
| Web | `/r/all`, `/r/popular`, `/r/{sub1}+{sub2}` | `feed` | `all`, `popular` or combined names |
| Web | `/user/{user}/m/{name}`, `/u/{user}/m/{name}` | `feed` | `{user}/m/{name}` |
| Web | Listings ending in `.rss` or `/.rss` | `feed` | Listing ID including any user tab |
| Web or embed | `/comments/{postId}` with optional `/{title}` | `post` | Post ID |
| Web or embed | `/comments/{postId}/{title}/{commentId}` | `comment` | Comment ID |
| Web | `/gallery/{id}`, `/poll/{id}`, `/tb/{id}` | `post` | Post ID |
| Web | `/c/{id}`, `/live/{id}` | `comment`, `live` respectively | Comment or live thread ID |
| Web | `/r/{sub}/collection/{uuid}` | `collection` | UUID |
| Web | `/r/{sub}/s/{code}`, `/u/{user}/s/{code}`, `/user/{user}/s/{code}` | `null` · `share` | Code |
| `reddit.app.link` | `/{code}` | `null` · `short` | Code |
| `redd.it` | `/{postId}`, `/{postId}/-/{commentId}` | `post`, `comment` respectively | Last ID |
| `i.redd.it` | `/{name}.{extension}` for JPG, JPEG, PNG, GIF or WebP | `image` | Name without extension |
| `v.redd.it` | `/{id}` | `video` | Media ID |
| Web | `/media?url={target}` | `image` or `video` | Same media ID as the target |

The canonical ID follows [Reddit's fullname format](https://www.reddit.com/dev/api/#fullnames) for posts (`t3_abc`) and comments (`t1_abc`). Image and video IDs identify the media itself. The viewer accepts one absolute HTTP(S) media target on `i.redd.it` or `v.redd.it`, decoded once.

Community and custom feed IDs omit the sort tab (`hot`, `new`, `top`, `rising`, `controversial` or `best`). For example, `/r/php/new.rss` gives `php` and `/user/Alice/comments/.rss` gives `Alice/comments`. Titles may contain UTF-8 or percent-encoded text. A final `comment`, `-` or feed/API suffix such as `.json` is invalid in the title position unless a comment ID follows.

## TikTok

`ExtendedTikTokExtractor` covers the original formats and the following routes. The provider is `Tiktok`. Web hosts are `tiktok.com` and `www.tiktok.com`. Mobile means `m.tiktok.com`.

| Host | Path | Resource | ID |
| --- | --- | --- | --- |
| Web or mobile | `/@{user}`, `/@{user}/live` | `profile`, `live` respectively | User |
| Web or mobile | `/@{user}/video/{id}`, `/@/video/{id}`, `/v/{id}.html`, `/v/{id}` | `video` | Video ID |
| Web or mobile | `/@{user}/photo/{id}` | `post` | Post ID |
| Web or mobile | `/live/event/{id}`, `/@{user}/story/{id}` | `live`, `story` respectively | Event or story ID |
| Web or mobile | `/@{user}/playlist/{title}-{id}`, `/@{user}/collection/{title}-{id}` | `playlist`, `collection` respectively | Digits after the final hyphen |
| Web | `/embed/@{user}` | `profile` | User |
| Web | `/embed/{id}`, `/embed/v2/{id}`, `/embed/v3/{id}` | `video` | Video ID |
| Web | `/player/v1/{id}` | `post` | Path ID |
| Web | `/player/v1?listType=playlist&list={id}` | `playlist` | List ID |
| Web or mobile | `/share/video/{id}`, `/share/photo/{id}`, `/share/user/{id}`, `/share/live/{id}` | `video`, `post`, `profile`, `live` respectively · `share` | Numeric token |
| Mobile | `/h5/share/usr/{id}.html` | `profile` · `share` | Numeric token |
| `www.tiktokv.com`, `m.tiktokv.com` | `/share/video/{id}` | `video` · `share` | Numeric token |
| Web | `/t/{code}` | `video` · `short` | Code |
| `vm.tiktok.com`, `vt.tiktok.com` | `/{code}` | `video` · `short` | Code |

The four web and mobile share routes also accept `/i18n/share/`. A [player](https://developers.tiktok.com/docs/en/embed-player) path ID takes precedence over any playlist query. Legacy video routes can carry alphanumeric IDs. The standalone version markers `/embed/v2` and `/embed/v3` lack a video ID and throw `InvalidArgumentException` even when the validator reports `video`.

## Limits

The extractor follows the [validator 1.2 format catalog](https://github.com/andreinocenti/php-social-media-url-validator/blob/v1.2.0/docs/URL_FORMATS.md). It cannot confirm that content exists, resolve a handle to a DID, follow a share link or determine whether a channel is live.

Unsupported inputs include `at://` URIs, [Twitch mobile deep links](https://dev.twitch.tv/docs/mobile-deeplinks/), oEmbed API requests, discovery pages, standalone search results, Reddit preview hosts and streaming manifests. SnackVideo and Kuaishou are separate from Kwai. Pass a supported resource URL directly.
