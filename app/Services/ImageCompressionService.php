<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class ImageCompressionService
{
    /**
     * Compress and store an uploaded image to the public disk.
     *
     * @return array{path: string, original_bytes: int, compressed_bytes: int, savings_percent: int, driver: string}
     */
    public function compressWithMetrics(
        UploadedFile $file,
        string $directory = 'uploads',
        int $maxWidth = 1200,
        int $maxHeight = 1200,
        int $quality = 80,
        bool $squareCrop = false
    ): array {
        $sourcePath = $file->getRealPath();
        $originalBytes = $sourcePath && is_file($sourcePath) ? (int) filesize($sourcePath) : (int) $file->getSize();
        $directory = trim($directory, '/');
        $baseName = Str::uuid()->toString();

        if ($sourcePath && extension_loaded('gd')) {
            $gdResult = $this->compressWithGd($sourcePath, $directory, $baseName, $maxWidth, $maxHeight, $quality, $squareCrop);
            if ($gdResult !== null) {
                return $this->formatMetrics($gdResult, $originalBytes, 'php-gd');
            }
        }

        if ($sourcePath && $this->hasImageMagick()) {
            $magickResult = $this->compressWithImageMagick($sourcePath, $directory, $baseName, $maxWidth, $maxHeight, $quality, $squareCrop);
            if ($magickResult !== null) {
                return $this->formatMetrics($magickResult, $originalBytes, 'imagemagick');
            }
        }

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $storedPath = $file->storeAs($directory, "{$baseName}.{$extension}", 'public');

        return $this->formatMetrics((string) $storedPath, $originalBytes, 'raw-storage');
    }

    public function compressAndStore(
        UploadedFile $file,
        string $directory = 'uploads',
        int $maxWidth = 1200,
        int $maxHeight = 1200,
        int $quality = 80,
        bool $squareCrop = false
    ): string {
        return $this->compressWithMetrics($file, $directory, $maxWidth, $maxHeight, $quality, $squareCrop)['path'];
    }

    public function deleteStored(?string $path): void
    {
        if (! $path || str_starts_with($path, '/') || str_starts_with($path, 'http')) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function compressWithGd(
        string $sourcePath,
        string $directory,
        string $baseName,
        int $maxWidth,
        int $maxHeight,
        int $quality,
        bool $squareCrop
    ): ?string {
        $imageInfo = @getimagesize($sourcePath);
        if ($imageInfo === false) {
            return null;
        }

        [$origWidth, $origHeight, $type] = $imageInfo;
        $srcImage = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_GIF => @imagecreatefromgif($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if (! $srcImage) {
            return null;
        }

        $srcX = 0;
        $srcY = 0;
        $srcW = $origWidth;
        $srcH = $origHeight;

        if ($squareCrop) {
            $side = min($origWidth, $origHeight);
            $srcX = (int) floor(($origWidth - $side) / 2);
            $srcY = (int) floor(($origHeight - $side) / 2);
            $srcW = $side;
            $srcH = $side;
            $targetW = min($maxWidth, $side);
            $targetH = min($maxHeight, $side);
        } else {
            $ratio = min($maxWidth / max(1, $origWidth), $maxHeight / max(1, $origHeight), 1.0);
            $targetW = max(1, (int) round($origWidth * $ratio));
            $targetH = max(1, (int) round($origHeight * $ratio));
        }

        $dstImage = imagecreatetruecolor($targetW, $targetH);
        if (! $dstImage) {
            imagedestroy($srcImage);

            return null;
        }

        imagealphablending($dstImage, false);
        imagesavealpha($dstImage, true);
        $transparent = imagecolorallocatealpha($dstImage, 255, 255, 255, 127);
        imagefilledrectangle($dstImage, 0, 0, $targetW, $targetH, $transparent);
        imagealphablending($dstImage, true);

        imagecopyresampled($dstImage, $srcImage, 0, 0, $srcX, $srcY, $targetW, $targetH, $srcW, $srcH);

        $useWebp = function_exists('imagewebp');
        $extension = $useWebp ? 'webp' : 'jpg';
        $relativePath = "{$directory}/{$baseName}.{$extension}";
        $tempFile = tempnam(sys_get_temp_dir(), 'nrn_img_');

        if ($tempFile === false) {
            imagedestroy($srcImage);
            imagedestroy($dstImage);

            return null;
        }

        $encoded = $useWebp
            ? @imagewebp($dstImage, $tempFile, $quality)
            : @imagejpeg($dstImage, $tempFile, $quality);

        imagedestroy($srcImage);
        imagedestroy($dstImage);

        if (! $encoded || ! is_file($tempFile)) {
            @unlink($tempFile);

            return null;
        }

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($binary === false) {
            return null;
        }

        Storage::disk('public')->put($relativePath, $binary);

        return $relativePath;
    }

    private function compressWithImageMagick(
        string $sourcePath,
        string $directory,
        string $baseName,
        int $maxWidth,
        int $maxHeight,
        int $quality,
        bool $squareCrop
    ): ?string {
        $binary = $this->magickBinary();
        if ($binary === null) {
            return null;
        }

        $relativePath = "{$directory}/{$baseName}.webp";
        $tempFile = tempnam(sys_get_temp_dir(), 'nrn_im_').'.webp';

        $args = [$binary, $sourcePath, '-auto-orient', '-strip'];
        if ($squareCrop) {
            $size = min($maxWidth, $maxHeight);
            $args = array_merge($args, ['-resize', "{$size}x{$size}^", '-gravity', 'center', '-extent', "{$size}x{$size}"]);
        } else {
            $args = array_merge($args, ['-resize', "{$maxWidth}x{$maxHeight}>"]);
        }
        $args = array_merge($args, ['-quality', (string) $quality, $tempFile]);

        $process = new Process($args);
        $process->setTimeout(15);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($tempFile)) {
            @unlink($tempFile);

            return null;
        }

        $contents = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($contents === false || $contents === '') {
            return null;
        }

        Storage::disk('public')->put($relativePath, $contents);

        return $relativePath;
    }

    private function hasImageMagick(): bool
    {
        return $this->magickBinary() !== null;
    }

    private function magickBinary(): ?string
    {
        foreach (['/usr/bin/magick', '/usr/bin/convert'] as $candidate) {
            if (is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array{path: string, original_bytes: int, compressed_bytes: int, savings_percent: int, driver: string}
     */
    private function formatMetrics(string $relativePath, int $originalBytes, string $driver): array
    {
        $compressedBytes = Storage::disk('public')->exists($relativePath)
            ? (int) Storage::disk('public')->size($relativePath)
            : $originalBytes;

        $savings = 0;
        if ($originalBytes > 0 && $compressedBytes < $originalBytes) {
            $savings = (int) round((($originalBytes - $compressedBytes) / $originalBytes) * 100);
        }

        return [
            'path' => $relativePath,
            'original_bytes' => $originalBytes,
            'compressed_bytes' => $compressedBytes,
            'savings_percent' => $savings,
            'driver' => $driver,
        ];
    }
}
