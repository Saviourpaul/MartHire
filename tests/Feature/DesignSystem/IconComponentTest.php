<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\View\ViewException;

test('every icon requested by a view exists in the icon set', function () {
    $requested = collect(File::allFiles(resource_path('views')))
        ->flatMap(fn ($file) => [
            ...(preg_match_all('/<x-icon name="([a-z0-9-]+)"/', $file->getContents(), $m) ? $m[1] : []),
            ...(preg_match_all("/'icon' => '([a-z0-9-]+)'/", $file->getContents(), $m) ? $m[1] : []),
        ])
        ->unique();

    foreach ($requested as $name) {
        expect(Blade::render('<x-icon name="'.$name.'" />'))->toContain('<svg');
    }
});

test('an unknown icon name fails loudly instead of rendering an arrow', function () {
    Blade::render('<x-icon name="definitely-not-an-icon" />');
})->throws(ViewException::class, 'Unknown icon [definitely-not-an-icon].');
