<?php

namespace App\Console\Commands;

use App\Services\ProfilePhotoStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** One-off move of profile photos from the public disk to the private disk. */
class PrivatizeProfilePhotos extends Command
{
    protected $signature = 'media:privatize-profile-photos';

    protected $description = 'Move account and application profile photos off the public disk';

    public function handle(ProfilePhotoStore $photos): int
    {
        $moved = 0;
        $skipped = 0;

        foreach (Storage::disk('public')->files(ProfilePhotoStore::DIRECTORY) as $path) {
            $photos->privatize($path) ? $moved++ : $skipped++;
        }

        $this->info("Moved {$moved} profile photos to the private disk; skipped {$skipped}.");

        return self::SUCCESS;
    }
}
