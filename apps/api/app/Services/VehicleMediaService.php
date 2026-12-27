<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class VehicleMediaService
{
    public function store(Vehicle $vehicle, UploadedFile $file): VehicleImage
    {
        $mime = $this->realMime($file);
        if (! in_array($mime, config('media.allowed_mimes'), true)) {
            throw ValidationException::withMessages([
                'photos' => 'Seules les images JPEG, PNG ou WebP sont acceptées.',
            ]);
        }

        if ($file->getSize() > ((int) config('media.max_kilobytes')) * 1024) {
            throw ValidationException::withMessages([
                'photos' => 'Chaque image doit peser au plus '.(int) config('media.max_kilobytes').' Ko.',
            ]);
        }

        $disk = (string) config('media.disk');
        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $basename = Str::uuid()->toString();
        $directory = 'vehicles/'.$vehicle->id;
        $path = $directory.'/'.$basename.'.'.$extension;

        Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()) ?: '');

        [$width, $height] = getimagesize($file->getRealPath()) ?: [null, null];
        $variants = $this->variants($file->getRealPath(), $disk, $directory, $basename);

        $position = (int) $vehicle->images()->max('position') + 1;
        $isMain = ! $vehicle->images()->where('is_main', true)->exists();

        return $vehicle->images()->create([
            'disk' => $disk,
            'path' => $path,
            'thumb_path' => $variants['thumb'],
            'webp_path' => $variants['webp'],
            'mime' => $mime,
            'bytes' => (int) $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => trim($vehicle->brand?->name.' '.$vehicle->model),
            'position' => $isMain ? 0 : $position,
            'is_main' => $isMain,
        ]);
    }

    public function setMain(Vehicle $vehicle, VehicleImage $image): void
    {
        $vehicle->images()->where('is_main', true)->update(['is_main' => false]);
        $image->forceFill(['is_main' => true])->save();
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorder(Vehicle $vehicle, array $orderedIds): void
    {
        foreach ($orderedIds as $position => $id) {
            $vehicle->images()->whereKey($id)->update(['position' => $position]);
        }
    }

    public function delete(VehicleImage $image): void
    {
        $disk = Storage::disk($image->disk);
        foreach ([$image->path, $image->thumb_path, $image->webp_path] as $path) {
            if (is_string($path) && $path !== '') {
                $disk->delete($path);
            }
        }

        $wasMain = $image->is_main;
        $vehicle = $image->vehicle;
        $image->delete();

        if ($wasMain && $vehicle !== null) {
            $next = $vehicle->images()->orderBy('position')->first();
            $next?->forceFill(['is_main' => true])->save();
        }
    }

    private function realMime(UploadedFile $file): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string) $finfo->file($file->getRealPath());
    }

    /**
     * @return array{thumb: string|null, webp: string|null}
     */
    private function variants(string $source, string $disk, string $directory, string $basename): array
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatetruecolor')) {
            return ['thumb' => null, 'webp' => null];
        }

        $image = $this->readImage($source);
        if ($image === null) {
            return ['thumb' => null, 'webp' => null];
        }

        $webpPath = $directory.'/'.$basename.'.webp';
        $thumbPath = $directory.'/'.$basename.'-thumb.webp';

        Storage::disk($disk)->put($webpPath, $this->encodeWebp($image, 1600));
        Storage::disk($disk)->put($thumbPath, $this->encodeWebp($this->resize($image, 480), 480));
        imagedestroy($image);

        return ['thumb' => $thumbPath, 'webp' => $webpPath];
    }

    private function readImage(string $source): ?\GdImage
    {
        $data = file_get_contents($source);
        if ($data === false) {
            return null;
        }

        $image = @imagecreatefromstring($data);

        return $image instanceof \GdImage ? $image : null;
    }

    private function resize(\GdImage $image, int $maxWidth): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width <= $maxWidth) {
            return $image;
        }

        $targetHeight = (int) round($height * ($maxWidth / $width));
        $resized = imagecreatetruecolor($maxWidth, $targetHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $targetHeight, $width, $height);

        return $resized;
    }

    private function encodeWebp(\GdImage $image, int $maxWidth): string
    {
        $prepared = $this->resize($image, $maxWidth);
        ob_start();
        imagewebp($prepared, null, 82);
        $binary = (string) ob_get_clean();
        if ($prepared !== $image) {
            imagedestroy($prepared);
        }

        return $binary;
    }
}
