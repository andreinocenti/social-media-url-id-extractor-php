<?php

use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\InstagramExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\KwaiExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Platforms\LinkedInExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum as Category;
use AndreInocenti\SocialMediaUrlValidator\ExtendedUrlValidator;

// Run this file independently with any 1.x validator, including versions without
// PLAYLIST, ACTIVITY, STORY or GROUP.
it('extracts IDs using categories available since validator 1.0.0', function (
    string $url, string $type, string $id, ?string $canonicalId
) {
    $dto = (new SocialMediaUrlIdExtractor())->extract($url);
    expect($dto->id)->toBe($id)
        ->and($dto->resourceType)->toBe($type)
        ->and($dto->canonicalId)->toBe($canonicalId);
})->with([
    ['https://instagram.com/example', 'profile', 'example', null],
    ['https://instagram.com/tv/CODE/', 'igtv', 'CODE', 'CODE'],
    ['https://x.com/example', 'profile', 'example', null],
    ['https://tiktok.com/@example', 'profile', 'example', null],
    ['https://facebook.com/profile.php?id=12345', 'profile', '12345', null],
    ['https://youtube.com/channel/UC12345', 'channel', 'UC12345', null],
    ['https://youtube.com/shorts/Abc123Xyz12', 'shorts', 'Abc123Xyz12', 'Abc123Xyz12'],
    ['https://linkedin.com/feed/update/urn:li:activity:123', 'post', '123', '123'],
]);

it('rejects mismatched categories even when newer enum cases are unavailable', function () {
    expect(fn () => (new InstagramExtractor())->extractId('https://instagram.com/example', Category::CHANNEL))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => (new LinkedInExtractor())->extractId('https://linkedin.com/in/example', Category::CHANNEL))
        ->toThrow(InvalidArgumentException::class);
});

it('keeps extended platforms out of the default catalog across validator versions', function () {
    expect(fn () => (new SocialMediaUrlIdExtractor())->extract('kwai.com/@example'))
        ->toThrow(Exception::class, 'Provider (Social Media) is not supported');

    $kwai = new KwaiExtractor();
    if (class_exists(ExtendedUrlValidator::class)) {
        expect($kwai->extractId('kwai.com/@example', Category::PROFILE))->toBe('example');
    } else {
        expect(fn () => $kwai->extractId('kwai.com/@example', Category::PROFILE))
            ->toThrow(LogicException::class, 'php-social-media-url-validator 1.2');
    }
});
