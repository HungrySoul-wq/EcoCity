<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class EventImageService
{
    private const DISK = 'public';

    private const DIRECTORY = 'events';

    private const MAX_FILE_SIZE = 2 * 1024 * 1024;

    private const MIN_WIDTH = 800;

    private const MIN_HEIGHT = 450;

    private const VARIANTS = [
        'card' => [
            'width' => 400,
            'height' => 225,
        ],
        'full' => [
            'width' => 1200,
            'height' => 675,
        ],
    ];

    /**
     * Создаёт две WebP-версии изображения.
     *
     * Исходный файл не сохраняется.
     *
     * @return array{image_card_path: string, image_full_path: string}
     */
    public function process(UploadedFile $file): array
    {
        $this->validateFile($file);

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'image' => 'Не удалось прочитать загруженное изображение.',
            ]);
        }

        $imageInfo = @getimagesizefromstring($contents);

        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                'image' => 'Загруженный файл не является корректным изображением.',
            ]);
        }

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        if (! in_array($imageInfo['mime'] ?? null, $allowedMimeTypes, true)) {
            throw ValidationException::withMessages([
                'image' => 'Допускаются только изображения JPEG, PNG и WebP.',
            ]);
        }

        $sourceWidth = (int) $imageInfo[0];
        $sourceHeight = (int) $imageInfo[1];

        if (
            $sourceWidth < self::MIN_WIDTH
            || $sourceHeight < self::MIN_HEIGHT
        ) {
            throw ValidationException::withMessages([
                'image' => 'Размер изображения должен быть не менее 800 × 450 пикселей.',
            ]);
        }

        if (! function_exists('imagewebp')) {
            throw new RuntimeException(
                'Для обработки изображений необходима поддержка WebP в расширении GD.'
            );
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw ValidationException::withMessages([
                'image' => 'Не удалось декодировать изображение.',
            ]);
        }

        $filename = Str::uuid()->toString();

        $savedPaths = [];

        try {
            foreach (self::VARIANTS as $variant => $dimensions) {
                $destination = $this->createVariant(
                    $source,
                    $sourceWidth,
                    $sourceHeight,
                    $dimensions['width'],
                    $dimensions['height']
                );

                $path = self::DIRECTORY
                    .'/'
                    .$filename
                    .'_'
                    .$variant
                    .'.webp';

                try {
                    ob_start();

                    $success = imagewebp($destination, null, 85);

                    $webpContents = ob_get_clean();

                    if (! $success || ! is_string($webpContents) || $webpContents === '') {
                        throw new RuntimeException(
                            'Не удалось преобразовать изображение в WebP.'
                        );
                    }

                    if (! Storage::disk(self::DISK)->put($path, $webpContents)) {
                        throw new RuntimeException(
                            'Не удалось сохранить обработанное изображение.'
                        );
                    }

                    $savedPaths[$variant] = $path;
                } finally {
                    imagedestroy($destination);
                }
            }
        } catch (\Throwable $exception) {
            if ($savedPaths !== []) {
                Storage::disk(self::DISK)->delete(array_values($savedPaths));
            }

            throw $exception;
        } finally {
            imagedestroy($source);
        }

        return [
            'image_card_path' => $savedPaths['card'],
            'image_full_path' => $savedPaths['full'],
        ];
    }

    /**
     * Удаляет обе версии изображения.
     */
    public function delete(
        ?string $cardPath,
        ?string $fullPath
    ): void {
        $paths = array_filter([
            $cardPath,
            $fullPath,
        ]);

        if ($paths !== []) {
            Storage::disk(self::DISK)->delete(array_values($paths));
        }
    }

    /**
     * Создаёт изображение с центральной обрезкой до 16:9.
     */
    private function createVariant(
        \GdImage $source,
        int $sourceWidth,
        int $sourceHeight,
        int $targetWidth,
        int $targetHeight
    ): \GdImage {
        $sourceRatio = $sourceWidth / $sourceHeight;
        $targetRatio = $targetWidth / $targetHeight;

        if ($sourceRatio > $targetRatio) {
            $cropHeight = $sourceHeight;
            $cropWidth = (int) round($sourceHeight * $targetRatio);
            $sourceX = (int) floor(($sourceWidth - $cropWidth) / 2);
            $sourceY = 0;
        } else {
            $cropWidth = $sourceWidth;
            $cropHeight = (int) round($sourceWidth / $targetRatio);
            $sourceX = 0;
            $sourceY = (int) floor(($sourceHeight - $cropHeight) / 2);
        }

        $destination = imagecreatetruecolor(
            $targetWidth,
            $targetHeight
        );

        if ($destination === false) {
            throw new RuntimeException(
                'Не удалось создать изображение для обработки.'
            );
        }

        imagealphablending($destination, false);
        imagesavealpha($destination, true);

        $background = imagecolorallocatealpha(
            $destination,
            255,
            255,
            255,
            0
        );

        imagefilledrectangle(
            $destination,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $background
        );

        $success = imagecopyresampled(
            $destination,
            $source,
            0,
            0,
            $sourceX,
            $sourceY,
            $targetWidth,
            $targetHeight,
            $cropWidth,
            $cropHeight
        );

        if (! $success) {
            imagedestroy($destination);

            throw new RuntimeException(
                'Не удалось изменить размер изображения.'
            );
        }

        return $destination;
    }

    /**
     * Проверяет размер и фактическое содержимое загруженного файла.
     */
    private function validateFile(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'image' => 'Загрузка изображения завершилась ошибкой.',
            ]);
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw ValidationException::withMessages([
                'image' => 'Размер изображения не должен превышать 2 МБ.',
            ]);
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'image' => 'Не удалось прочитать загруженный файл.',
            ]);
        }

        $imageInfo = @getimagesizefromstring($contents);

        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                'image' => 'Загруженный файл не является изображением.',
            ]);
        }

        if (! in_array($imageInfo['mime'] ?? null, [
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true)) {
            throw ValidationException::withMessages([
                'image' => 'Допускаются только изображения JPEG, PNG и WebP.',
            ]);
        }
    }
}
