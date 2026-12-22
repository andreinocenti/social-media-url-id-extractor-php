<?php

use AndreInocenti\SocialMediaUrlIdExtractor\SocialMediaUrlIdExtractor;
use AndreInocenti\SocialMediaUrlIdExtractor\Dto\SocialMediaUrlIdExtractorDto;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsEnum;
use AndreInocenti\SocialMediaUrlValidator\Enums\PlatformsCategoriesEnum;

beforeEach(function () {
    $this->service = new SocialMediaUrlIdExtractor();
});

it('valid cases return correct DTO', function () {
    $cases = [
        ['https://www.instagram.com/johndoe/', 'johndoe', PlatformsEnum::INSTAGRAM, PlatformsCategoriesEnum::PROFILE],
        ['https://facebook.com/profile.php?id=12345', '12345', PlatformsEnum::FACEBOOK, PlatformsCategoriesEnum::PROFILE],
        ['https://x.com/user/status/67890', '67890', PlatformsEnum::X, PlatformsCategoriesEnum::POST],
        ['https://linkedin.com/in/test-user', 'test-user', PlatformsEnum::LINKEDIN, PlatformsCategoriesEnum::PROFILE],
        ['https://www.linkedin.com/in/janedoe/', 'janedoe', PlatformsEnum::LINKEDIN, PlatformsCategoriesEnum::PROFILE],
        ['https://www.youtube.com/watch?v=VIDEO123', 'VIDEO123', PlatformsEnum::YOUTUBE, PlatformsCategoriesEnum::VIDEO],
        ['https://youtu.be/VIDEO123', 'VIDEO123', PlatformsEnum::YOUTUBE, PlatformsCategoriesEnum::VIDEO],
        ['https://tiktok.com/@user/video/1234567890', '1234567890', PlatformsEnum::TIKTOK, PlatformsCategoriesEnum::VIDEO],
        ['https://www.youtube.com/@MyClappy', '@MyClappy', PlatformsEnum::YOUTUBE, PlatformsCategoriesEnum::CHANNEL],
        ['https://www.youtube.com/@canaldigplay/', '@canaldigplay', PlatformsEnum::YOUTUBE, PlatformsCategoriesEnum::CHANNEL],
    ];

    foreach ($cases as [$url, $id, $platform, $resource]) {
        $dto = $this->service->extract($url);
        expect($dto)->toBeInstanceOf(SocialMediaUrlIdExtractorDto::class)
            ->and($dto->id)->toBe($id)
            ->and($dto->provider)->toBe($platform->value)
            ->and($dto->resourceType)->toBe($resource->value);
    }
});

it('throws on unsupported provider', function () {
    $this->service->extract('https://unknown.fake/path');
})->throws(Exception::class, 'Provider (Social Media) is not supported');

it('throws on invalid URL format', function () {
    $this->service->extract('not a url');
})->throws(Exception::class);

it('extracts publications and redirects with the installed validator', function (
    string $url, PlatformsEnum $provider, string $type, string $id, ?string $urn = null
) {
    $dto = $this->service->extract($url);

    expect($dto->url)->toBe($url)
        ->and($dto->provider)->toBe($provider->value)
        ->and($dto->resourceType)->toBe($type)
        ->and($dto->id)->toBe($id)
        ->and($dto->urn)->toBe($urn);
})->with([
    ['https://www.youtube.com/shorts/Abc123Xyz12', PlatformsEnum::YOUTUBE, 'shorts', 'Abc123Xyz12'],
    ['https://m.youtube.com/shorts/A-b_C/?feature=share#t=5', PlatformsEnum::YOUTUBE, 'shorts', 'A-b_C'],
    ['https://youtube.com/@Example/shorts', PlatformsEnum::YOUTUBE, 'channel', '@Example'],
    ['https://www.youtube.com/@Example/shorts/?ref=1#top', PlatformsEnum::YOUTUBE, 'channel', '@Example'],
    ['https://youtube.com/Example/shorts/', PlatformsEnum::YOUTUBE, 'channel', 'Example'],
    ['https://youtube.com/Example/shorts#top', PlatformsEnum::YOUTUBE, 'channel', 'Example'],
    ['https://youtu.be/Abc123Xyz12?t=10#start', PlatformsEnum::YOUTUBE, 'video', 'Abc123Xyz12'],
    ['https://youtube.com/watch?list=PLabc&v=Abc123Xyz12&t=2', PlatformsEnum::YOUTUBE, 'video', 'Abc123Xyz12'],
    ['https://youtube.com/watch?v=ActualVideo&list=PLabc', PlatformsEnum::YOUTUBE, 'video', 'ActualVideo'],
    ['https://youtube.com/watch?list=P&V=TRACKING&v=ActualVideo', PlatformsEnum::YOUTUBE, 'video', 'ActualVideo'],
    ['https://youtube.com/watch?V=LegacyVideo', PlatformsEnum::YOUTUBE, 'video', 'LegacyVideo'],
    ['https://youtube.com/playlist?list=First&list=Second', PlatformsEnum::YOUTUBE, 'playlist', 'First'],
    ['https://facebook.com/profile.php?ref=1&id=00456#top', PlatformsEnum::FACEBOOK, 'profile', '00456'],
    ['https://facebook.com/profile.php?ref=1', PlatformsEnum::FACEBOOK, 'profile', 'profile.php'],
    ['https://x.com/example/statuses/12345', PlatformsEnum::X, 'post', '12345'],
    ['https://mobile.twitter.com/example/statuses/000123456789012345678901/photo/1/?s=1#x', PlatformsEnum::X, 'post', '000123456789012345678901'],
    ['https://x.com/example/status/12345/video/1', PlatformsEnum::X, 'post', '12345'],
    ['https://br.linkedin.com/posts/example_update-activity-1234567890123456789-AbCD', PlatformsEnum::LINKEDIN, 'post', '1234567890123456789', 'urn:li:activity:1234567890123456789'],
    ['https://www.linkedin.com/feed/update/urn:li:activity:1234567890123456789/?trk=1', PlatformsEnum::LINKEDIN, 'post', '1234567890123456789', 'urn:li:activity:1234567890123456789'],
    ['https://linkedin.com/posts/example_postIdXYZ?trk=activity-1234', PlatformsEnum::LINKEDIN, 'post', 'postIdXYZ'],
    ['https://linkedin.com/posts/example_how-to-share-5-tips-for-teams', PlatformsEnum::LINKEDIN, 'post', 'how-to-share-5-tips-for-teams'],
    ['https://linkedin.com/posts/other_how-to-share-5-documents', PlatformsEnum::LINKEDIN, 'post', 'how-to-share-5-documents'],
    ['https://linkedin.com/posts/example_market-share-2025-report', PlatformsEnum::LINKEDIN, 'post', 'market-share-2025-report'],
    ['https://linkedin.com/posts/acme_br_postIdXYZ/?trk=abc', PlatformsEnum::LINKEDIN, 'post', 'postIdXYZ'],
    ['https://linkedin.com/posts/acme_br_share-1234567890123456', PlatformsEnum::LINKEDIN, 'post', 'share-1234567890123456'],
    ['https://linkedin.com/posts/acme_br_share-00012345678901234', PlatformsEnum::LINKEDIN, 'post', '00012345678901234', 'urn:li:share:00012345678901234'],
    ['https://linkedin.com/posts/acme_br_market-share-2025-activity-1234567890123456789-x_Yz', PlatformsEnum::LINKEDIN, 'post', '1234567890123456789', 'urn:li:activity:1234567890123456789'],
    ['https://linkedin.com/feed/update/urn:li:activity:123', PlatformsEnum::LINKEDIN, 'post', '123', 'urn:li:activity:123'],
    ['https://www.facebook.com/groups/1234/permalink/56789/?ref=abc', PlatformsEnum::FACEBOOK, 'post', '56789'],
    ['https://instagram.com/stories/example/12345/', PlatformsEnum::INSTAGRAM, 'story', '12345'],
    ['https://lnkd.in/dExample?trk=test', PlatformsEnum::LINKEDIN, 'short_link', 'dExample'],
    ['https://fb.watch/AbC123/', PlatformsEnum::FACEBOOK, 'short_link', 'AbC123'],
    ['https://vm.tiktok.com/AbCdEf/', PlatformsEnum::TIKTOK, 'short_link', 'AbCdEf'],
    ['https://vt.tiktok.com/AbCdEf?x=1', PlatformsEnum::TIKTOK, 'short_link', 'AbCdEf'],
    ['https://www.tiktok.com/t/AbCdEf/#test', PlatformsEnum::TIKTOK, 'short_link', 'AbCdEf'],
]);

it('rejects incomplete routes even when classified as a profile or channel', function (string $url) {
    expect(fn () => $this->service->extract($url))->toThrow(Exception::class);
})->with([
    'https://lnkd.in/p/', 'https://instagram.com/share/', 'https://instagram.com/reels/',
    'https://facebook.com/share/', 'https://facebook.com/photo.php?fbid=', 'https://youtube.com/live/',
    'https://youtube.com/shorts/', 'https://x.com/example/statuses/', 'https://x.com.example.org/a/statuses/12',
]);
