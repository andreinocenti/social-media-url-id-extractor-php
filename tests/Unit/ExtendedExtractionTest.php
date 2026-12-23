<?php

use AndreInocenti\SocialMediaUrlIdExtractor\Contracts\PlatformExtractorInterface;
use AndreInocenti\SocialMediaUrlIdExtractor\Dto\SocialMediaUrlIdExtractorDto;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\BlueskyExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\ExtendedTikTokExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\KwaiExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\RedditExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\ThreadsExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\TwitchExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;
use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

if (!class_exists(ExtendedUrlValidator::class)) {
    return;
}

it('extracts the seven fields of extended links only after opt-in', function (
    string $url, string $provider, ?string $category, string $id, ?string $canonicalId, string $linkType
) {
    $service = new SocialMediaUrlIdExtractor(validator: new ExtendedUrlValidator());
    $dto = $service->extract(url: $url);
    expect($dto)->toBeInstanceOf(SocialMediaUrlIdExtractorDto::class)
        ->and((array) $dto)->toBe([
            'url' => $url,
            'id' => $id,
            'provider' => $provider,
            'resourceType' => $category,
            'urn' => null,
            'canonicalId' => $canonicalId,
            'linkType' => $linkType,
        ]);

    expect(fn () => (new SocialMediaUrlIdExtractor())->extract($url))
        ->toThrow(Exception::class, 'Provider (Social Media) is not supported');

    $extractor = match ($provider) {
        'Kwai' => new KwaiExtractor(),
        'Twitch' => new TwitchExtractor(),
        'Bluesky' => new BlueskyExtractor(),
        'Threads' => new ThreadsExtractor(),
        'Reddit' => new RedditExtractor(),
        'Tiktok' => new ExtendedTikTokExtractor(),
    };
    expect($extractor)->toBeInstanceOf(PlatformExtractorInterface::class);
    if ($category !== null) {
        expect($extractor->extractId(url: $url, resourceType: Category::from($category)))->toBe($id);
    }
    expect(fn () => $extractor->extractId($url, Category::COMPANY))->toThrow(InvalidArgumentException::class);
})->with(require __DIR__ . '/../Fixtures/extendedLinks.php');

it('preserves original DTOs with either validator', function (string $url) {
    $original = new SocialMediaUrlIdExtractor(new UrlValidator());
    $extended = new SocialMediaUrlIdExtractor(new ExtendedUrlValidator());
    expect((array) $extended->extract($url))->toBe((array) $original->extract($url));
})->with([
    'instagram.com/example/p/AbC123',
    'facebook.com/profile.php?id=00001',
    'x.com/name/status/000123',
    'linkedin.com/feed/update/urn:li:activity:123',
    'youtube.com/watch?V=Tracking&v=ActualVideo',
    'tiktok.com/@Example.Name',
    'tiktok.com/@user-name/video/Ab_c-01',
    'm.tiktok.com/@user/photo/123',
    'tiktok.com/player/v1/123?listType=playlist&list=321',
    'www.tiktok.com/embed/00123',
    'tiktok.com/embed/v2/123',
    'm.tiktok.com/v/00123.html',
    'vm.tiktok.com/AbC-X_1',
    'vt.tiktok.com/AbC',
    'tiktok.com/t/AbC',
]);

it('respects the opt-in boundary for validator subclasses', function () {
    $legacy = new class extends UrlValidator {
        public function detectSocialMedia(string $url): ?string
        {
            return 'Reddit';
        }
    };
    $extended = new class extends ExtendedUrlValidator {};
    expect(fn () => (new SocialMediaUrlIdExtractor($legacy))->extract('redd.it/abc'))
        ->toThrow(Exception::class, 'Provider (Social Media) is not supported');
    expect((new SocialMediaUrlIdExtractor($extended))->extract('redd.it/abc')->id)->toBe('abc');
});

it('rejects redirects that a custom validator mislabels as direct content', function (string $url) {
    $validator = new class extends ExtendedUrlValidator {
        public function detectLinkType(string $url): ?string
        {
            return 'direct';
        }
    };

    expect(fn () => (new SocialMediaUrlIdExtractor($validator))->extract($url))
        ->toThrow(InvalidArgumentException::class, 'Link type does not match');
})->with(['go.bsky.app/Code', 'k.kwai.com/l/Code', 'vt.tiktok.com/Code', 'tiktok.com/share/video/123']);

it('isolates the additional TikTok patterns from the original extractor', function (string $url) {
    expect(fn () => (new SocialMediaUrlIdExtractor())->extract($url))->toThrow(InvalidArgumentException::class);
    expect((new SocialMediaUrlIdExtractor(new ExtendedUrlValidator()))->extract($url)->id)->toBe('Code_1');
})->with([
    'm.tiktok.com/@Code_1', 'm.tiktok.com/v/Code_1', 'tiktok.com/embed/Code_1', 'tiktok.com/embed/v2/Code_1',
]);

it('rejects bare TikTok embed versions despite legacy video classification', function (string $url) {
    $validator = new ExtendedUrlValidator();
    expect($validator->detectSocialMediaCategory($url))->toBe('video');
    expect(fn () => (new SocialMediaUrlIdExtractor($validator))->extract($url))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => (new ExtendedTikTokExtractor())->extractId($url, Category::VIDEO))
        ->toThrow(InvalidArgumentException::class);
})->with(['tiktok.com/embed/v2/', 'tiktok.com/embed/v3', 'https://www.tiktok.com/EMBED/V3/?ref=123#test']);
