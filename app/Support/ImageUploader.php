<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores uploaded images on the public disk, resizing and re-encoding them
 * with GD. Re-encoding strips metadata and any embedded payloads.
 */
class ImageUploader
{
    public function store(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $name = $directory.'/'.now()->format('Y/m').'/'.Str::uuid();

        if (in_array($extension, ['svg', 'ico'], true) || ! function_exists('imagecreatefromstring')) {
            return $file->storeAs(dirname($name), basename($name).'.'.$extension, 'public');
        }

        try {
            $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

            if ($source === false) {
                throw new \RuntimeException('Unreadable image');
            }

            $width = imagesx($source);
            $height = imagesy($source);

            if ($width > $maxWidth) {
                $newHeight = (int) round($height * ($maxWidth / $width));
                $resized = imagecreatetruecolor($maxWidth, $newHeight);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $source, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
                imagedestroy($source);
                $source = $resized;
            }

            $usePng = $extension === 'png';
            ob_start();
            $usePng ? imagepng($source, null, 8) : (function_exists('imagewebp') ? imagewebp($source, null, $quality) : imagejpeg($source, null, $quality));
            $binary = (string) ob_get_clean();
            imagedestroy($source);

            $path = $name.'.'.($usePng ? 'png' : (function_exists('imagewebp') ? 'webp' : 'jpg'));
            Storage::disk('public')->put($path, $binary);

            return $path;
        } catch (Throwable $e) {
            Log::warning('Image optimisation failed, storing original.', ['error' => $e->getMessage()]);

            return $file->storeAs(dirname($name), basename($name).'.'.$extension, 'public');
        }
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Replace an existing image path with a new upload, deleting the old one.
     */
    public function replace(?UploadedFile $file, ?string $existing, string $directory, int $maxWidth = 1600): ?string
    {
        if (! $file) {
            return $existing;
        }

        $this->delete($existing);

        return $this->store($file, $directory, $maxWidth);
    }
}
