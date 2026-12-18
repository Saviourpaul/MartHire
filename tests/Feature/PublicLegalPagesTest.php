<?php

it('serves the privacy policy and terms to signed-out visitors', function (string $uri, string $title, string $relatedRoute, string $updated) {
    $response = $this->get($uri);

    $response->assertOk()
        ->assertSee($title)
        ->assertSee($updated)
        ->assertSee('href="'.route($relatedRoute).'"', false)
        ->assertSee('Terms of Service')
        ->assertSee('Privacy Policy');
})->with([
    ['/privacy-policy', 'Privacy Policy', 'terms-of-service', '18 December 2026'],
    ['/terms-of-service', 'Terms of Service', 'privacy-policy', '28 November 2026'],
]);

it('shows both legal pages in the public footer', function () {
    $this->get(route('privacy-policy'))
        ->assertOk()
        ->assertSee('href="'.route('terms-of-service').'"', false)
        ->assertSee('href="'.route('privacy-policy').'"', false);
});

it('renders configured support details on both legal pages', function () {
    $settings = \App\Models\PlatformSetting::query()->find(1) ?? new \App\Models\PlatformSetting;
    $settings->forceFill([
        'support_email' => 'privacy@example.test',
        'support_phone' => '+234 800 000 0000',
        'support_address' => '1 Test Road, Lagos',
        'support_url' => 'https://support.example.test',
    ])->save();

    foreach (['privacy-policy', 'terms-of-service'] as $routeName) {
        $this->get(route($routeName))
            ->assertOk()
            ->assertSee('privacy@example.test')
            ->assertSee('+234 800 000 0000')
            ->assertSee('1 Test Road, Lagos')
            ->assertSee('https://support.example.test');
    }
});
