<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class VehicleMediaService
{
    private const MAX_DIMENSION = 10000;

    public function store(Vehicle $vehicle, UploadedFile $file): VehicleImage
    {
        [$localPath, $shouldCleanup] = $this->materializeLocalPath($file);

        try {
            $mime = $this->realMime($localPath);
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

            $dimensions = @getimagesize($localPath);
            if ($dimensions === false || $dimensions[0] <= 0 || $dimensions[1] <= 0 || $dimensions[0] > self::MAX_DIMENSION || $dimensions[1] > self::MAX_DIMENSION) {
                throw ValidationException::withMessages([
                    'photos' => 'Le fichier envoyé n\'est pas une image valide.',
                ]);
            }
            [$width, $height] = [(int) $dimensions[0], (int) $dimensions[1]];

            $disk = (string) config('media.disk');
            $extension = match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };
            $basename = Str::uuid()->toString();
            $directory = 'vehicles/'.$vehicle->id;
            $path = $directory.'/'.$basename.'.'.$extension;

            $gdImage = $this->readImage($localPath);
            if (function_exists('imagecreatefromstring') && $gdImage === null) {
                throw ValidationException::withMessages([
                    'photos' => 'Impossible de décoder cette image.',
                ]);
            }

            // Ré-encodage propre pour supprimer les métadonnées EXIF et bloquer les polyglottes
            $sanitizedBinary = $gdImage !== null
                ? $this->encodeOriginal($gdImage, $mime)
                : (file_get_contents($localPath) ?: '');

            Storage::disk($disk)->put($path, $sanitizedBinary);

            $variants = $gdImage !== null
                ? $this->variantsFromGd($gdImage, $disk, $directory, $basename)
                : ['thumb' => null, 'webp' => null];

            if ($gdImage !== null) {
                imagedestroy($gdImage);
            }

            $position = (int) $vehicle->images()->max('position') + 1;
            $isMain = ! $vehicle->images()->where('is_main', true)->exists();

            return $vehicle->images()->create([
                'disk' => $disk,
                'path' => $path,
                'thumb_path' => $variants['thumb'],
                'webp_path' => $variants['webp'],
                'mime' => $mime,
                'bytes' => strlen($sanitizedBinary),
                'width' => $width,
                'height' => $height,
                'alt' => trim($vehicle->brand?->name.' '.$vehicle->model),
                'position' => $isMain ? 0 : $position,
                'is_main' => $isMain,
            ]);
        } finally {
            if ($shouldCleanup && is_file($localPath)) {
                @unlink($localPath);
            }
        }
    }

    /**
     * @throws AuthorizationException
     */
    public function setMain(Vehicle $vehicle, VehicleImage $image): void
    {
        if ($image->vehicle_id !== $vehicle->id) {
            throw new AuthorizationException('Cette image n\'appartient pas à ce véhicule.');
        }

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

    /**
     * @return array{0: string, 1: bool}
     */
    private function materializeLocalPath(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
            return [$realPath, false];
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'mecano_img_');
        if ($tmpPath === false) {
            throw ValidationException::withMessages([
                'photos' => 'Impossible de préparer le fichier image.',
            ]);
        }

        file_put_contents($tmpPath, $file->get());

        return [$tmpPath, true];
    }

    private function realMime(string $localPath): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string) $finfo->file($localPath);
    }

    private function encodeOriginal(\GdImage $image, string $mime): string
    {
        ob_start();
        match ($mime) {
            'image/png' => imagepng($image, null, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($image, null, 85) : imagejpeg($image, null, 85),
            default => imagejpeg($image, null, 85),
        };

        return (string) ob_get_clean();
    }

    /**
     * @return array{thumb: string|null, webp: string|null}
     */
    private function variantsFromGd(\GdImage $image, string $disk, string $directory, string $basename): array
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatetruecolor')) {
            return ['thumb' => null, 'webp' => null];
        }

        $webpPath = $directory.'/'.$basename.'.webp';
        $thumbPath = $directory.'/'.$basename.'-thumb.webp';

        Storage::disk($disk)->put($webpPath, $this->encodeWebp($image, 1600));
        Storage::disk($disk)->put($thumbPath, $this->encodeWebp($image, 480));

        return ['thumb' => $thumbPath, 'webp' => $webpPath];
    }

    private function readImage(string $source): ?\GdImage
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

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

        $targetHeight = max(1, (int) round($height * ($maxWidth / $width)));
        $resized = imagecreatetruecolor($maxWidth, $targetHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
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
