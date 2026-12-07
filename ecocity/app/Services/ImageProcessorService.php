<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageProcessorService
{
    /**
     * @return array{preview: string, full: string}
     */
    public function processEventImage(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        $info = @getimagesize($realPath);
        if (! $info) {
            throw new \RuntimeException('Не удалось прочитать параметры загруженного изображения.');
        }

        [$srcW, $srcH, $type] = $info;
        $srcImg = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $srcImg) {
            throw new \RuntimeException('Неподдерживаемый формат изображения.');
        }

        $uuid = (string) Str::uuid();
        $previewRel = "events/{$uuid}_400x225.webp";
        $fullRel = "events/{$uuid}_1200x675.webp";

        Storage::disk('public')->makeDirectory('events');

        $this->resizeAndSaveWebp($srcImg, $srcW, $srcH, 400, 225, Storage::disk('public')->path($previewRel));
        $this->resizeAndSaveWebp($srcImg, $srcW, $srcH, 1200, 675, Storage::disk('public')->path($fullRel));

        imagedestroy($srcImg);

        return [
            'preview' => $previewRel,
            'full' => $fullRel,
        ];
    }

    private function resizeAndSaveWebp($srcImg, int $srcW, int $srcH, int $targetW, int $targetH, string $destPath): void
    {
        $targetRatio = $targetW / $targetH;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $srcX = (int) floor(($srcW - $cropW) / 2);
            $srcY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $srcX = 0;
            $srcY = (int) floor(($srcH - $cropH) / 2);
        }

        $dstImg = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($dstImg, false);
        imagesavealpha($dstImg, true);

        imagecopyresampled(
            $dstImg,
            $srcImg,
            0,
            0,
            $srcX,
            $srcY,
            $targetW,
            $targetH,
            $cropW,
            $cropH
        );

        imagewebp($dstImg, $destPath, 85);
        imagedestroy($dstImg);
    }

    public function deletePaths(?string $previewPath, ?string $fullPath): void
    {
        if ($previewPath) {
            Storage::disk('public')->delete($previewPath);
        }
        if ($fullPath) {
            Storage::disk('public')->delete($fullPath);
        }
    }
}
