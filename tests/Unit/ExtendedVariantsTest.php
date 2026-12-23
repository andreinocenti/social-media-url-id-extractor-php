<?php

use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\BlueskyExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\ExtendedTikTokExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\KwaiExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\RedditExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\ThreadsExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\TwitchExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

if (!class_exists(ExtendedUrlValidator::class)) {
    return;
}

beforeEach(function () {
    $this->service = new SocialMediaUrlIdExtractor(new ExtendedUrlValidator());
});

it('extracts IDs from alternate routes without losing case or leading zeros', function (
    string $url, string $category, string $id, ?string $canonicalId, string $linkType = 'direct'
) {
    $dto = $this->service->extract($url);
    expect($dto->url)->toBe($url)
        ->and($dto->resourceType)->toBe($category)
        ->and($dto->id)->toBe($id)
        ->and($dto->canonicalId)->toBe($canonicalId)
        ->and($dto->linkType)->toBe($linkType)
        ->and($dto->urn)->toBeNull();
})->with([
    ['kwai.com/search/ação/video/0009223372036854775808123', 'video', '0009223372036854775808123', '0009223372036854775808123'],
    ['m.kwai.com/user/%40Br_User?sharePage=user', 'profile', 'Br_User', null],
    ['kwai-video.com/u/%40Br_User/ID-1_', 'profile', 'ID-1_', null, 'share'],
    ['kw.ai/u/%40Br_User/?code=123', 'profile', 'Br_User', null, 'share'],
    ['s.kw.ai/p/0?sharePage=live', 'post', '0', null, 'short'],
    ['player.twitch.tv/?video=v123&collection=abc&CHANNEL=Foo&channel=bar', 'live', 'Foo', null],
    ['player.twitch.tv/?collection=abc&Video=V00123&video=bad', 'video', '00123', '00123'],
    ['player.twitch.tv?Collection=ABC_-1&collection=other', 'collection', 'ABC_-1', 'ABC_-1'],
    ['clips.twitch.tv/embed?Clip=A_b-C&clip=other&parent=a&parent=b', 'clip', 'A_b-C', 'A_b-C'],
    ['clips.twitch.tv/Foo/embed?clip=other', 'clip', 'embed', 'embed'],
    ['twitch.tv/Foo/schedule?VodId=00012&vodID=no', 'video', '00012', '00012'],
    ['twitch.tv/Foo/videos/past-broadcasts?vodId=99', 'channel', 'Foo', null],
    ['twitch.tv/Foo/videos/highlights', 'channel', 'Foo', null],
    ['go.twitch.tv/Foo/videos/uploads', 'channel', 'Foo', null],
    ['bsky.app/profile/Demo.Example.COM/post/foo%3Abar', 'post', 'foo:bar', null],
    ['bsky.app/profile/did%3Aweb%3Aexample.org/post/a%7Eb/quotes', 'post', 'a~b', 'at://did:web:example.org/app.bsky.feed.post/a~b'],
    ['bsky.app/profile/did:web:example.org/feed/K/liked-by', 'feed', 'K', 'at://did:web:example.org/app.bsky.feed.generator/K'],
    ['bsky.app/profile/did:web:example.org/lists/K', 'list', 'K', 'at://did:web:example.org/app.bsky.graph.list/K'],
    ['bsky.app/profile/did:web:example.org/rss', 'feed', 'did:web:example.org', null],
    ['bsky.app/profile/bsky.app/post/' . str_repeat('a', 512), 'post', str_repeat('a', 512), null],
    ['www.threads.com/%40User.Name/replies?next=/post/Other', 'profile', 'User.Name', null],
    ['threads.net/%40User.Name/post/media/embed', 'post', 'media', 'media'],
    ['threads.com/t/embed/media', 'post', 'embed', 'embed'],
    ['reddit.com/user/Name/comments/.rss', 'feed', 'Name/comments', null],
    ['reddit.com/u/Name/m/new/top/.rss', 'feed', 'Name/m/new', null],
    ['reddit.com/r/php+laravel/new.rss', 'feed', 'php+laravel', null],
    ['reddit.com/r/comments/comments/AbC/0', 'post', 'AbC', 't3_AbC'],
    ['reddit.com/u/Name/comments/AbC/ação%20👋/DEf?context=5', 'comment', 'DEf', 't1_DEf'],
    ['reddit.com/comments/abc/%63omment/def', 'comment', 'def', 't1_def'],
    ['reddit.com/comments/abc/%2D/def', 'comment', 'def', 't1_def'],
    ['reddit.com/comments/abc/title%2Ejson/def', 'comment', 'def', 't1_def'],
    ['reddit.com/comments/abc/title%252Ejson', 'post', 'abc', 't3_abc'],
    ['i.redd.it/File_1.JPEG', 'image', 'File_1', 'File_1'],
    ['i.redd.it/abc.gif', 'image', 'abc', 'abc'],
    ['i.redd.it/File-2.png', 'image', 'File-2', 'File-2'],
    ['v.redd.it/media?url=https://v.redd.it/other', 'video', 'media', 'media'],
    ['reddit.com/media?URL=https://v.redd.it/AbC&url=https://v.redd.it/other', 'video', 'AbC', 'AbC'],
    ['reddit.com/media?url=https%3A%2F%2Fi.redd.it%2FImg.webp%3Fx%3D1%23top', 'image', 'Img', 'Img'],
    ['m.tiktok.com/@Name/live?room_id=123', 'live', 'Name', null],
    ['tiktok.com/live/event/000', 'live', '000', '000'],
    ['m.tiktok.com/v/000123', 'video', '000123', '000123'],
    ['tiktok.com/@Name/playlist/Album-2025-00042', 'playlist', '00042', '00042'],
    ['m.tiktok.com/@Name/collection/Música%20favorita-0001', 'collection', '0001', '0001'],
    ['tiktok.com/player/v1/?LIST=00123&listType=playlist&list=bad', 'playlist', '00123', '00123'],
    ['tiktok.com/player/v1/123?playlist=456,789', 'post', '123', '123'],
    ['tiktok.com/player/v1/123?listType=playlist&list=456', 'post', '123', '123'],
    ['tiktok.com/i18n/share/live/000123', 'live', '000123', null, 'share'],
    ['m.tiktokv.com/share/video/000123', 'video', '000123', null, 'share'],
    ['m.tiktok.com/h5/share/usr/000123.HTML', 'profile', '000123', null, 'share'],
]);

it('scopes identical keys to the author, collection and type of record', function () {
    $urls = [
        'bsky.app/profile/did:web:first.org/post/abc',
        'bsky.app/profile/did:web:second.org/post/abc',
        'bsky.app/profile/did:web:first.org/lists/abc',
        'reddit.com/comments/abc',
        'redd.it/123/-/abc',
    ];
    $results = array_map(fn ($url) => $this->service->extract($url), $urls);
    expect(array_unique(array_column($results, 'id')))->toBe(['abc'])
        ->and(array_unique(array_column($results, 'canonicalId')))->toHaveCount(count($urls));
});

it('rejects invalid routes both directly and through the service', function (
    string $class, Category $category, string $url
) {
    expect(fn () => (new $class())->extractId($url, $category))->toThrow(InvalidArgumentException::class);
    expect(fn () => $this->service->extract($url))->toThrow(Exception::class);
})->with([
    [KwaiExtractor::class, Category::VIDEO, 'kwai.com.evil.org/@user/video/123'],
    [KwaiExtractor::class, Category::VIDEO, 'kwai.com/search/one%252Ftwo/video/12'],
    [KwaiExtractor::class, Category::POST, 'm.kwai.com/photo/123'],
    [KwaiExtractor::class, Category::PROFILE, 'kwai.com/%2540name'],
    [TwitchExtractor::class, Category::CHANNEL, 'twitch.tv/directory'],
    [TwitchExtractor::class, Category::VIDEO, 'player.twitch.tv/?channel=&video=v123'],
    [TwitchExtractor::class, Category::CLIP, 'clips.twitch.tv/embed?clip=&clip=Other'],
    [TwitchExtractor::class, Category::VIDEO, 'player.twitch.tv/#video=v123'],
    [BlueskyExtractor::class, Category::POST, 'bsky.app/profile/did:plc:invalid/post/123'],
    [BlueskyExtractor::class, Category::POST, 'bsky.app/profile/example.org/post/a%2Fb'],
    [BlueskyExtractor::class, Category::POST, 'bsky.app/profile/example.org/post/' . str_repeat('a', 513)],
    [BlueskyExtractor::class, Category::PROFILE, 'api.bsky.social'],
    [ThreadsExtractor::class, Category::POST, 'threads.net/t/AbC/extra'],
    [ThreadsExtractor::class, Category::PROFILE, 'https://threads.com@example.org/@user'],
    [ThreadsExtractor::class, Category::PROFILE, 'threads.net/@a..b'],
    [RedditExtractor::class, Category::POST, 'reddit.com/comments/abc/%63omment'],
    [RedditExtractor::class, Category::POST, 'reddit.com/comments/abc/title%2Erss'],
    [RedditExtractor::class, Category::POST, 'reddit.com/comments/abc/%2E%2E/def'],
    [RedditExtractor::class, Category::IMAGE, 'reddit.com/media?url=https://i.redd.it@example.org/img.jpg'],
    [RedditExtractor::class, Category::IMAGE, 'reddit.com/media?url=https%253A%252F%252Fi.redd.it%252Fabc.jpg'],
    [RedditExtractor::class, Category::VIDEO, 'reddit.com/media?url=https://reddit.com/media?url=https://v.redd.it/id'],
    [RedditExtractor::class, Category::VIDEO, 'v.redd.it/abc/DASH_1080.mp4'],
    [ExtendedTikTokExtractor::class, Category::PLAYLIST, 'tiktok.com/player/v1?listType=playlist&list=&list=123'],
    [ExtendedTikTokExtractor::class, Category::PLAYLIST, 'tiktok.com/player/v1?listType=playlist#list=123'],
    [ExtendedTikTokExtractor::class, Category::COLLECTION, 'tiktok.com/@user/collection/a%2Fb-123'],
    [ExtendedTikTokExtractor::class, Category::VIDEO, 'tiktok.com/embed/v3/abc'],
    [ExtendedTikTokExtractor::class, Category::LIVE, 'tiktok.com/@user/live/123'],
]);
