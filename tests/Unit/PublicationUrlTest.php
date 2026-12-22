<?php

use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum as Provider;
use AndreInocenti\SocialMediaUrlValidator\UrlValidator;

// Simulate only the classification supplied by newer validators.
function extractorWithClassification(
    Provider $provider,
    ?string $category,
    ?string $linkType = null,
): SocialMediaUrlIdExtractor {
    $validator = new class($provider, $category, $linkType) extends UrlValidator {
        public function __construct(
            private Provider $provider,
            private ?string $category,
            private ?string $linkType,
        ) {
        }

        public function detectSocialMedia(string $url): string
        {
            return $this->provider->value;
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

it('extracts new publication formats after classification', function (
    string $url, Provider $provider, string $type, string $id
) {
    $dto = extractorWithClassification($provider, $type)->extract($url);
    expect($dto->url)->toBe($url)
        ->and($dto->provider)->toBe($provider->value)
        ->and($dto->resourceType)->toBe($type)
        ->and($dto->id)->toBe($id)
        ->and($dto->canonicalId)->toBe($id)
        ->and($dto->linkType)->toBe('direct')
        ->and($dto->urn)->toBeNull();
})->with([
    ['https://www.youtube.com/live/Abc123Xyz12/?t=30#x', Provider::YOUTUBE, 'video', 'Abc123Xyz12'],
    ['https://music.youtube.com/watch?si=abc&v=Abc123Xyz12#start', Provider::YOUTUBE, 'video', 'Abc123Xyz12'],
    ['https://music.youtube.com/watch/?list=123&v=AbC-1_&v=other#x', Provider::YOUTUBE, 'video', 'AbC-1_'],
    ['https://www.youtube.com/playlist?list=ABC#comment', Provider::YOUTUBE, 'playlist', 'ABC'],
    ['https://youtube.com/playlist/?ref=1&list=Ab_C-1#?list=XYZ', Provider::YOUTUBE, 'playlist', 'Ab_C-1'],
    ['youtube.com/playlist?LIST=Other&list=First&list=Second', Provider::YOUTUBE, 'playlist', 'First'],
    ['https://youtube.com/playlist?LIST=Legacy', Provider::YOUTUBE, 'playlist', 'Legacy'],
    ['https://youtube.com/embed/videoseries?list=PLfirst', Provider::YOUTUBE, 'playlist', 'PLfirst'],
    ['https://youtube.com/embed?listType=playlist&list=PLabc', Provider::YOUTUBE, 'playlist', 'PLabc'],
    ['https://youtube.com/c/Example?list=PLabc', Provider::YOUTUBE, 'playlist', 'PLabc'],
    ['https://www.instagram.com/reels/AbC_1-2/', Provider::INSTAGRAM, 'reel', 'AbC_1-2'],
    ['https://instagram.com/a.user/p/AbC_1-2/?igsh=123', Provider::INSTAGRAM, 'post', 'AbC_1-2'],
    ['https://instagram.com/p/AbC_1-2/embed/#x', Provider::INSTAGRAM, 'post', 'AbC_1-2'],
    ['https://www.facebook.com/photo.php?fbid=12345', Provider::FACEBOOK, 'post', '12345'],
    ['https://facebook.com/photo.php?FBID=987&fbid=123', Provider::FACEBOOK, 'post', '123'],
    ['https://facebook.com/photo.php?FBID=987', Provider::FACEBOOK, 'post', '987'],
    ['facebook.com/story.php?Story_Fbid=0123&Id=4', Provider::FACEBOOK, 'post', '0123'],
    ['https://facebook.com/photo.php/?ref=abc&fbid=12345&fbid=67890', Provider::FACEBOOK, 'post', '12345'],
    ['https://m.facebook.com/photo.php?set=23&fbid=000123456789012345678901&ref=1#x', Provider::FACEBOOK, 'post', '000123456789012345678901'],
    ['https://facebook.com/story.php?id=456&story_fbid=123', Provider::FACEBOOK, 'post', '123'],
    ['https://facebook.com/story.php/?ref=1&story_fbid=00123&x=5&id=456/#top', Provider::FACEBOOK, 'post', '00123'],
    ['https://facebook.com/watch?ref=1&v=AbC234#top', Provider::FACEBOOK, 'video', 'AbC234'],
    ['https://m.facebook.com/video.php?ref=1&v=000234/&v=456', Provider::FACEBOOK, 'video', '000234'],
    ['https://fb.com/example/posts/12345/?ref=test', Provider::FACEBOOK, 'post', '12345'],
    ['https://fb.com/example/posts/pfbidAbC_123', Provider::FACEBOOK, 'post', 'pfbidAbC_123'],
    ['https://www.tiktok.com/@example/photo/12345/?x=1', Provider::TIKTOK, 'post', '12345'],
    ['https://www.tiktok.com/player/v1/12345/?music_info=1#test', Provider::TIKTOK, 'post', '12345'],
    ['https://www.tiktok.com/player/v1/12345?autoplay=1', Provider::TIKTOK, 'video', '12345'],
    ['https://www.tiktok.com/v/12345.html/#x', Provider::TIKTOK, 'video', '12345'],
]);

it('separates link type from resource type for validators reporting only short_link', function (
    string $url, Provider $provider, string $linkType, ?string $category, string $token
) {
    $dto = extractorWithClassification($provider, 'short_link')->extract($url);
    expect($dto->resourceType)->toBe($category)
        ->and($dto->linkType)->toBe($linkType)
        ->and($dto->id)->toBe($token)
        ->and($dto->canonicalId)->toBeNull()
        ->and($dto->urn)->toBeNull();
})->with([
    ['https://lnkd.in/p/dEx-Am_ple/?trk=test', Provider::LINKEDIN, 'share', 'post', 'dEx-Am_ple'],
    ['https://lnkd.in/dExample', Provider::LINKEDIN, 'short', 'profile', 'dExample'],
    ['https://lnkd.in/P', Provider::LINKEDIN, 'short', 'profile', 'P'],
    ['https://instagram.com/share/AbC_12/?x=1', Provider::INSTAGRAM, 'share', null, 'AbC_12'],
    ['https://www.instagram.com/share/reel/AbC_12/', Provider::INSTAGRAM, 'share', 'reel', 'AbC_12'],
    ['https://facebook.com/share/p/AbC_12/', Provider::FACEBOOK, 'share', 'post', 'AbC_12'],
    ['https://www.facebook.com/share/r/AbC_12/?x=1', Provider::FACEBOOK, 'share', 'reel', 'AbC_12'],
    ['https://facebook.com/share/v/AbC_12/', Provider::FACEBOOK, 'share', 'video', 'AbC_12'],
    ['https://facebook.com/share/AbC_12/', Provider::FACEBOOK, 'share', null, 'AbC_12'],
    ['https://fb.watch/AbC-12/', Provider::FACEBOOK, 'short', 'video', 'AbC-12'],
    ['https://vm.tiktok.com/AbC-12/', Provider::TIKTOK, 'short', 'video', 'AbC-12'],
    ['https://vt.tiktok.com/AbC_12/', Provider::TIKTOK, 'short', 'video', 'AbC_12'],
    ['https://tiktok.com/t/AbC_12/', Provider::TIKTOK, 'short', 'video', 'AbC_12'],
    ['https://t.co/AbC123/?utm=test#x', Provider::X, 'short', null, 'AbC123'],
]);

it('preserves the LinkedIn namespace across publication formats', function (string $namespace) {
    $service = extractorWithClassification(Provider::LINKEDIN, 'post', 'direct');

    $id = '123456789012345678901';
    $urn = "urn:li:{$namespace}:{$id}";
    $shortUrn = "urn:li:{$namespace}:123";
    $embedded = $service->extract("https://linkedin.com/embed/feed/update/{$shortUrn}");
    expect($embedded->id)->toBe('123')->and($embedded->canonicalId)->toBe('123')->and($embedded->urn)->toBe($shortUrn);

    foreach ([
        "https://linkedin.com/feed/update/{$urn}/" => $id,
        "https://www.linkedin.com/embed/feed/update/{$urn}?trk=1" => $id,
        "https://br.linkedin.com/posts/example_update-{$namespace}-{$id}-AbCD/?x=1#top" => "update-{$namespace}-{$id}-AbCD",
        "https://linkedin.com/posts/example_{$namespace}-{$id}" => "{$namespace}-{$id}",
    ] as $url => $legacyId) {
        $dto = $service->extract($url);
        expect($dto->id)->toBe($legacyId)
            ->and($dto->canonicalId)->toBe($id)
            ->and($dto->linkType)->toBe('direct')
            ->and($dto->urn)->toBe($urn)
            ->and($dto->resourceType)->toBe('post');
    }
})->with(['activity', 'share', 'ugcPost']);

it('rejects malformed or mismatched classified URLs', function (string $url, Provider $provider, string $type) {
    $service = extractorWithClassification($provider, $type);
    expect(fn () => $service->extract($url))->toThrow(InvalidArgumentException::class);
})->with([
    ['https://www.youtube.com/watch?v=12345', Provider::YOUTUBE, 'shorts'],
    ['https://music.youtube.com/watch?x=v=abc#&v=123', Provider::YOUTUBE, 'video'],
    ['https://youtube.com/watch?v=&v=Second', Provider::YOUTUBE, 'video'],
    ['https://youtube.com/watch?v=ABC12345678?si=123', Provider::YOUTUBE, 'video'],
    ['https://youtube.com/watch?v=abc%20&v=Second', Provider::YOUTUBE, 'video'],
    ['https://youtube.com/playlist?ref=1#?list=XYZ', Provider::YOUTUBE, 'playlist'],
    ['https://youtube.com/playlist?list&list=XYZ', Provider::YOUTUBE, 'playlist'],
    ['https://x.com/a/statuses/12bad', Provider::X, 'post'],
    ['https://linkedin.com/embed/feed/update/urn:li:share:', Provider::LINKEDIN, 'post'],
    ['https://linkedin.com/feed/update/urn:li:person:123', Provider::LINKEDIN, 'post'],
    ['https://linkedin.com/posts/example_update-activity-123-extra/more', Provider::LINKEDIN, 'post'],
    ['https://instagram.com/p/abc/embed/extra', Provider::INSTAGRAM, 'post'],
    ['https://facebook.com/photo.php?not_fbid=123#&fbid=456', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/photo.php?fbid=123x', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/photo.php?fbid=&fbid=123', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/photo.php?FBID=123&fbid=', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/story.php?story_fbid=123#&id=456', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/story.php?story_fbid=123&id=abc', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/story.php?id=456&story_fbid=abc', Provider::FACEBOOK, 'post'],
    ['https://facebook.com/watch?ref=v=123', Provider::FACEBOOK, 'video'],
    ['https://facebook.com/watch?v=12345?ref=abc', Provider::FACEBOOK, 'video'],
    ['https://facebook.com/watch?ref=/videos/123', Provider::FACEBOOK, 'video'],
    ['https://facebook.com/video.php?v=abc&v=123', Provider::FACEBOOK, 'video'],
    ['https://facebook.com/video.php?ref=share', Provider::FACEBOOK, 'video'],
    ['https://facebook.com/video.php?v=', Provider::FACEBOOK, 'video'],
    ['https://facebook.com/video.php?ref=1&v=234', Provider::FACEBOOK, 'profile'],
    ['https://facebook.com/profile.php?id=&id=456', Provider::FACEBOOK, 'profile'],
    ['https://facebook.com/profile.php?id=bad#next=/instagram', Provider::FACEBOOK, 'profile'],
    ['https://facebook.com/profile.php?id=abc', Provider::FACEBOOK, 'profile'],
    ['https://www.tiktok.com/@example/photo/abc', Provider::TIKTOK, 'post'],
    ['https://www.tiktok.com/player/v1/', Provider::TIKTOK, 'video'],
    ['https://lnkd.in/p/', Provider::LINKEDIN, 'short_link'],
    ['https://instagram.com/share/reel/', Provider::INSTAGRAM, 'short_link'],
    ['https://facebook.com/share/p/', Provider::FACEBOOK, 'short_link'],
    ['https://t.co/abc/extra', Provider::X, 'short_link'],
    ['https://vt.tiktok.com.evil.test/xyz', Provider::TIKTOK, 'short_link'],
    ['https://youtu.be/123', Provider::YOUTUBE, 'short_link'],
]);

it('requires the validator to classify previously unknown routes', function (?string $category) {
    $service = extractorWithClassification(Provider::LINKEDIN, $category);
    expect(fn () => $service->extract('https://lnkd.in/p/dExample'))
        ->toThrow(Exception::class, 'Social Media resource type is not supported');
})->with([[null], ['unknown']]);

it('uses the link type even when the validator supplies a destination category', function (
    string $url, Provider $provider, ?string $category, string $linkType, string $id
) {
    $dto = extractorWithClassification($provider, $category, $linkType)->extract($url);
    $expectedCategory = $provider === Provider::LINKEDIN && $linkType === 'short' ? 'profile' : $category;
    expect($dto->resourceType)->toBe($expectedCategory)
        ->and($dto->linkType)->toBe($linkType)
        ->and($dto->canonicalId)->toBeNull()
        ->and($dto->id)->toBe($id)
        ->and($dto->provider)->toBe($provider->value)
        ->and($dto->urn)->toBeNull();
})->with([
    ['https://lnkd.in/p/dExample', Provider::LINKEDIN, 'post', 'share', 'dExample'],
    ['lnkd.in/dE_x-AMpLe/?trk=1#x', Provider::LINKEDIN, null, 'short', 'dE_x-AMpLe'],
    ['https://instagram.com/share/reel/AbC123/', Provider::INSTAGRAM, 'reel', 'share', 'AbC123'],
    ['https://instagram.com/share/AbC123/', Provider::INSTAGRAM, null, 'share', 'AbC123'],
    ['https://facebook.com/share/p/AbC123/', Provider::FACEBOOK, 'post', 'share', 'AbC123'],
    ['https://facebook.com/share/r/AbC123/', Provider::FACEBOOK, 'reel', 'share', 'AbC123'],
    ['https://fb.watch/AbC123/', Provider::FACEBOOK, 'video', 'short', 'AbC123'],
    ['https://vm.tiktok.com/AbC123/', Provider::TIKTOK, 'video', 'short', 'AbC123'],
    ['https://t.co/AbC123/', Provider::X, null, 'short', 'AbC123'],
]);
