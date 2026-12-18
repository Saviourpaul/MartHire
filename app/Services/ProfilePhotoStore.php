<?php

namespace App\Services;

use App\Models\ApplicationForm;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Account and application profile photos are personal data. They live on a
 * private disk and are only delivered through authorized routes.
 *
 * Photos uploaded before this change sit on the public disk under the same
 * key; they are still read from there until `media:privatize-profile-photos`
 * moves them, and they are no longer served by the public media endpoint.
 */
class ProfilePhotoStore
{
    public const DIRECTORY = 'profile-images';

    private const LEGACY_DISK = 'public';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public function diskName(): string
    {
        return (string) config('filesystems.profile_photos_disk', 'local');
    }

    public function store(UploadedFile $file): string
    {
        return $file->store(self::DIRECTORY, $this->diskName());
    }

    /** Returns the canonical key, or null for anything outside the photo directory. */
    public function normalize(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $path = ltrim($path, '/');
        foreach (['storage/', 'public/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
            }
        }

        if (strlen($path) > 320 || preg_match('~^'.self::DIRECTORY.'/[A-Za-z0-9][A-Za-z0-9._-]{0,254}$~D', $path) !== 1) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, self::EXTENSIONS, true) ? $path : null;
    }

    public function exists(?string $path): bool
    {
        return $this->locate($path) !== null;
    }

    /** Copies a photo into a new private key and returns that key. */
    public function copy(string $path, string $prefix): ?string
    {
        $located = $this->locate($path);
        if ($located === null) {
            return null;
        }

        [$disk, $key] = $located;
        $extension = strtolower(pathinfo($key, PATHINFO_EXTENSION));
        $copy = self::DIRECTORY.'/'.$prefix.bin2hex(random_bytes(16)).'.'.$extension;

        $contents = $disk->get($key);
        if (! is_string($contents) || ! $this->disk()->put($copy, $contents)) {
            return null;
        }

        return $copy;
    }

    /** Removes a photo from the private disk and any legacy public copy. */
    public function delete(?string $path): void
    {
        $path = $this->normalize($path);
        if ($path === null) {
            return;
        }

        $this->disk()->delete($path);
        Storage::disk(self::LEGACY_DISK)->delete($path);
    }

    /** Moves a legacy public photo to the private disk. Returns true when moved. */
    public function privatize(string $path): bool
    {
        $path = $this->normalize($path);
        $legacy = Storage::disk(self::LEGACY_DISK);
        if ($path === null || ! $legacy->exists($path)) {
            return false;
        }

        if (! $this->disk()->exists($path)) {
            $contents = $legacy->get($path);
            if (! is_string($contents) || ! $this->disk()->put($path, $contents)) {
                return false;
            }
        }

        return $legacy->delete($path);
    }

    public function userUrl(User $user): ?string
    {
        $path = $this->normalize($user->profile_image_path);

        return $path !== null && $this->exists($path)
            ? route('profile-photos.user', ['user' => $user->id, 'v' => substr(sha1($path), 0, 12)])
            : null;
    }

    public function applicationUrl(ApplicationForm $application): ?string
    {
        $path = $this->normalize($application->profile_image_path);

        return $path !== null && $this->exists($path)
            ? route('profile-photos.application', ['applicationForm' => $application, 'v' => substr(sha1($path), 0, 12)])
            : null;
    }

    public function response(?string $path): Response
    {
        $located = $this->locate($path);
        abort_if($located === null, 404);

        [$disk, $key] = $located;

        try {
            $size = $disk->size($key);
            $contents = $size > 0 && $size <= config('public-media.max_bytes') ? $disk->get($key) : null;
            $image = is_string($contents) ? @getimagesizefromstring($contents) : false;
            $mimeType = is_array($image) ? ($image['mime'] ?? null) : null;
        } catch (Throwable $exception) {
            report($exception);
            abort(404);
        }

        abort_unless(in_array($mimeType, config('public-media.mime_types', []), true), 404);

        return response($contents, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($contents),
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Content-Disposition' => 'inline',
        ]);
    }

    /** @return array{0: Filesystem, 1: string}|null */
    private function locate(?string $path): ?array
    {
        $path = $this->normalize($path);
        if ($path === null) {
            return null;
        }

        try {
            foreach ([$this->disk(), Storage::disk(self::LEGACY_DISK)] as $disk) {
                if ($disk->exists($path)) {
                    return [$disk, $path];
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return null;
    }

    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($this->diskName());

        return $disk;
    }
}
