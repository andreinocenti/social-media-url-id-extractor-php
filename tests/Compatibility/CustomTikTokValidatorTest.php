<?php

use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

if (!class_exists(ExtendedUrlValidator::class)) {
    return;
}

function extractorWithCustomTikTokCategory(?string $category, ?string $linkType): SocialMediaUrlIdExtractor
{
    $validator = new class($category, $linkType) extends ExtendedUrlValidator {
        public function __construct(private ?string $category, private ?string $linkType)
        {
            parent::__construct();
        }

        public function detectSocialMediaCategory(string $url): ?string
        {
            return $this->category;
        }

        public function detectLinkType(string $url): ?string
        {
            return $this->linkType;
        }
    };

    return new SocialMediaUrlIdExtractor($validator);
}

it('keeps the 1.1 TikTok DTO for custom categories', function (
    string $url, ?string $category, ?string $linkType, string $id, string $resource, ?string $canonicalId, string $type
) {
    $dto = extractorWithCustomTikTokCategory($category, $linkType)->extract($url);
    expect((array) $dto)->toBe([
        'url' => $url,
        'id' => $id,
        'provider' => 'Tiktok',
        'resourceType' => $resource,
        'urn' => null,
        'canonicalId' => $canonicalId,
        'linkType' => $type,
    ]);
})->with(function () {
    foreach (['direct', null] as $type) {
        yield ['tiktok.com/@Foo', 'user', $type, 'Foo', 'user', null, 'direct'];
        yield ['tiktok.com/player/v1/0007', 'video', $type, '0007', 'video', '0007', 'direct'];
    }

    foreach (['vm.tiktok.com/AbC' => 'AbC', 'vt.tiktok.com/X_y' => 'X_y', 'tiktok.com/t/Xy' => 'Xy'] as $url => $id) {
        // In 1.1 an explicit short link took precedence over the supplied destination category.
        foreach (['user', 'profile', 'post', 'story', 'playlist', 'live', 'short_link', 'company', null] as $category) {
            yield [$url, $category, 'short', $id, 'video', null, 'short'];
        }
        yield [$url, 'short_link', null, $id, 'video', null, 'short'];
    }
});

it('keeps incompatible TikTok classifications out of the legacy path', function (
    string $url, ?string $category, ?string $type
) {
    $service = extractorWithCustomTikTokCategory($category, $type);
    expect(fn () => $service->extract($url))->toThrow(InvalidArgumentException::class);
})->with([
    ['tiktok.com/@Foo/photo/0007', 'video', 'direct'],
    ['tiktok.com/@Foo/video/0007', 'post', 'direct'],
    ['tiktok.com/@Foo', 'video', 'direct'],
    ['tiktok.com/@Foo', 'user', 'short'],
    ['tiktok.com/player/v1/0007', 'video', 'share'],
    ['tiktok.com/player/v1?listType=playlist&list=0007', 'video', 'direct'],
    ['tiktok.com/share/video/0007', 'short_link', 'share'],
    ['vm.tiktok.com/AbC', 'short_link', 'direct'],
    ['vt.tiktok.com/AbC', 'profile', 'share'],
    ['tiktok.com/t/AbC', 'profile', null],
    ['tiktok.com/@Foo/video/0007', 'short_link', null],
]);

it('requires a native TikTok route even when a subclass supplies the provider', function (string $url) {
    $validator = new class extends ExtendedUrlValidator {
        public function detectSocialMedia(string $url): ?string
        {
            return 'Tiktok';
        }

        public function detectSocialMediaCategory(string $url): ?string
        {
            return 'video';
        }
    };

    expect(fn () => (new SocialMediaUrlIdExtractor($validator))->extract($url))
        ->toThrow(InvalidArgumentException::class);
})->with(['https://vm.tiktok.com.example.org/AbC', 'm.tiktok.com/player/v1/0007']);
