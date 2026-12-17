<?php

test('how it works is public and links the real recruitment journey to working destinations', function () {
    $response = $this->get(route('how-it-works'))->assertOk()->assertViewIs('HowItWorks')
        ->assertSee('How Marthire')->assertSee('Build a structured workflow')->assertSee('Centralize every application')
        ->assertSee('Guide candidates forward')->assertSee('Confirm the hire and close the role')
        ->assertSee('Mark the interview completed')->assertSee('href="'.route('contact').'"', false)
        ->assertSee('href="'.route('workable-jobs.index').'"', false)
        ->assertDontSee('NearbyWorks')->assertDontSee('asset/nearbyworks', false);

    $html = $response->getContent();
    preg_match_all('/href="#([^"]+)"/', $html, $anchors);
    foreach ($anchors[1] as $id) {
        expect($html)->toContain('id="'.$id.'"');
    }
    expect(substr_count($html, 'class="nw-how-feature__visual"'))->toBe(3)
        ->and(substr_count($html, 'class="nw-shot__image"'))->toBe(8)
        ->and(substr_count($html, 'Shown with sample data.'))->toBe(7);
});

test('public navigation and metadata use Marthire and expose how it works', function () {
    foreach (['/', '/About', '/ContactUs', '/login', '/register', '/how-it-works'] as $url) {
        $this->get($url)->assertOk()->assertSee('| Marthire', false)
            ->assertSee('href="'.route('how-it-works').'"', false)
            ->assertDontSee('NearbyWorks')->assertDontSee('Nearbywork@gmail.com');
    }
});

test('every how it works screenshot is served from the local Marthire assets in every size', function () {
    $html = $this->get(route('how-it-works'))->assertOk()->getContent();
    preg_match_all('/<img[^>]+class="nw-shot__image"[^>]*>/', $html, $images);
    expect($images[0])->toHaveCount(8);

    foreach ($images[0] as $tag) {
        preg_match('/srcset="([^"]+)"/', $tag, $srcset);
        $candidates = array_map(fn (string $candidate) => strtok(trim($candidate), ' '), explode(',', html_entity_decode($srcset[1])));
        expect($candidates)->toHaveCount(2);

        foreach ($candidates as $url) {
            expect($url)->toContain('/asset/marthire/how-it-works/app/');
            $path = public_path('asset/marthire/how-it-works/app/'.basename(parse_url($url, PHP_URL_PATH)));
            expect(is_file($path))->toBeTrue();
            expect(getimagesize($path)[2])->toBe(IMAGETYPE_WEBP);
        }
    }
});
