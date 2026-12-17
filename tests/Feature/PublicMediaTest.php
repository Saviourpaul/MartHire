<?php

use Illuminate\Support\Facades\Storage;

test('an allow-listed public image can be served without a storage symlink', function () {
    Storage::fake('public');
    Storage::disk('public')->put('job-logos/logo.jpg', file_get_contents(base_path('tests/Fixtures/applications/profile.png')));

    $this->get(route('public-media.show', ['path' => 'job-logos/logo.jpg']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $cacheControl = $this->get(route('public-media.show', ['path' => 'job-logos/logo.jpg']))
        ->headers->get('Cache-Control');
    expect($cacheControl)->toContain('public', 'max-age=86400', 'stale-while-revalidate=604800');
});

test('the media endpoint does not expose paths outside its public image allow-list', function () {
    Storage::fake('public');
    Storage::disk('public')->put('application-documents/1/resume.pdf', 'private resume');
    Storage::disk('public')->put('user-identification-documents/1/passport.jpg', 'private identity document');

    $this->get(route('public-media.show', ['path' => 'application-documents/1/resume.pdf']))->assertNotFound();
    $this->get(route('public-media.show', ['path' => 'user-identification-documents/1/passport.jpg']))->assertNotFound();
    $this->get('/media/profile-images/%2e%2e%2fjob-logos/logo.jpg')->assertNotFound();
});

test('the media endpoint rejects missing and non-image public files', function () {
    Storage::fake('public');
    Storage::disk('public')->put('job-logos/not-an-image.jpg', 'not an image');

    $this->get(route('public-media.show', ['path' => 'job-logos/missing.jpg']))->assertNotFound();
    $this->get(route('public-media.show', ['path' => 'job-logos/not-an-image.jpg']))->assertNotFound();
});

test('profile photos are never served by the public media endpoint', function () {
    Storage::fake('public');
    Storage::disk('public')->put('profile-images/avatar.png', file_get_contents(base_path('tests/Fixtures/applications/profile.png')));

    $this->get(route('public-media.show', ['path' => 'profile-images/avatar.png']))->assertNotFound();
});
