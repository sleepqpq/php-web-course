<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Media;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Единая точка работы с медиа: проверяет содержимое файла, генерирует ключи,
 * создаёт thumbnail и согласует операции Flysystem с записью Doctrine.
 */
final class MediaStorage
{
    private const MAX_SIZE = 5_000_000;
    private const MAX_DIMENSION = 6000;
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private readonly FilesystemOperator $storage,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function store(UploadedFile $file, Product $product, ?User $uploadedBy): Media
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Загруженный файл не прошёл проверку PHP.');
        }

        $path = $file->getPathname();
        $size = filesize($path);
        if ($size === false || $size < 1) {
            throw new \InvalidArgumentException('Пустой файл не разрешён.');
        }
        if ($size > self::MAX_SIZE) {
            throw new \InvalidArgumentException('Размер изображения не должен превышать 5 000 000 байт.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($path);
        if (!is_string($mimeType) || !in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new \InvalidArgumentException('Разрешены только настоящие изображения JPEG, PNG и WebP.');
        }

        $imageInfo = @getimagesize($path);
        if (!is_array($imageInfo) || !isset($imageInfo[0], $imageInfo[1], $imageInfo[2])) {
            throw new \InvalidArgumentException('Файл не является корректным изображением.');
        }
        [$width, $height, $imageType] = $imageInfo;
        $imageMime = image_type_to_mime_type($imageType);
        if ($imageMime !== $mimeType) {
            throw new \InvalidArgumentException('Тип содержимого файла не совпадает с форматом изображения.');
        }
        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new \InvalidArgumentException('Ширина и высота изображения не должны превышать 6000 пикселей.');
        }

        if (!function_exists('imagecreatefromstring')) {
            throw new \RuntimeException('Для создания миниатюр необходимо включить расширение PHP GD.');
        }

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = $extensions[$mimeType];
        $storageKey = bin2hex(random_bytes(16)) . '.' . $extension;
        $thumbnailKey = bin2hex(random_bytes(16)) . '-thumb.' . $extension;
        $checksum = hash_file('sha256', $path);
        if (!is_string($checksum)) {
            throw new \RuntimeException('Не удалось вычислить SHA-256 изображения.');
        }

        $thumbnailPath = $this->createThumbnail($path, $mimeType, $width, $height);
        $originalStream = fopen($path, 'rb');
        $thumbnailStream = fopen($thumbnailPath, 'rb');
        if (!is_resource($originalStream) || !is_resource($thumbnailStream)) {
            if (is_resource($originalStream)) { fclose($originalStream); }
            if (is_resource($thumbnailStream)) { fclose($thumbnailStream); }
            @unlink($thumbnailPath);
            throw new \RuntimeException('Не удалось открыть файл для сохранения.');
        }

        $connection = $this->entityManager->getConnection();
        $writtenKeys = [];
        $connection->beginTransaction();
        try {
            $writtenKeys[] = $storageKey;
            $this->storage->writeStream($storageKey, $originalStream);
            $writtenKeys[] = $thumbnailKey;
            $this->storage->writeStream($thumbnailKey, $thumbnailStream);

            $media = new Media(
                storageKey: $storageKey,
                thumbnailStorageKey: $thumbnailKey,
                originalName: $file->getClientOriginalName(),
                mimeType: $mimeType,
                size: (int) $size,
                checksum: $checksum,
                width: $width,
                height: $height,
                product: $product,
                uploadedBy: $uploadedBy,
            );
            $this->entityManager->persist($media);
            $this->entityManager->flush();
            $connection->commit();

            return $media;
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            foreach ($writtenKeys as $key) {
                try {
                    $this->storage->delete($key);
                } catch (\Throwable $cleanupException) {
                    $this->logger->error('Не удалось удалить временный файл после ошибки загрузки.', [
                        'storage_key' => $key,
                        'exception' => $cleanupException,
                    ]);
                }
            }
            throw $exception;
        } finally {
            fclose($originalStream);
            fclose($thumbnailStream);
            @unlink($thumbnailPath);
        }
    }

    /** @return resource */
    public function readStream(string $storageKey)
    {
        return $this->storage->readStream($storageKey);
    }

    public function delete(Media $media): void
    {
        $keys = [$media->getStorageKey(), $media->getThumbnailStorageKey()];
        $backups = [];
        foreach ($keys as $key) {
            if ($this->storage->fileExists($key)) {
                $backups[$key] = $this->storage->read($key);
            }
        }

        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        $deleted = [];
        try {
            foreach ($keys as $key) {
                if (array_key_exists($key, $backups)) {
                    $this->storage->delete($key);
                    $deleted[] = $key;
                }
            }
            $this->entityManager->remove($media);
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            foreach ($deleted as $key) {
                try {
                    $this->storage->write($key, $backups[$key]);
                } catch (\Throwable $restoreException) {
                    $this->logger->critical('Не удалось восстановить файл после отката удаления.', [
                        'storage_key' => $key,
                        'exception' => $restoreException,
                    ]);
                }
            }
            throw $exception;
        }
    }

    private function createThumbnail(string $sourcePath, string $mimeType, int $width, int $height): string
    {
        $sourceBytes = file_get_contents($sourcePath);
        if (!is_string($sourceBytes)) {
            throw new \RuntimeException('Не удалось прочитать изображение для миниатюры.');
        }
        $source = @imagecreatefromstring($sourceBytes);
        unset($sourceBytes);
        if ($source === false) {
            throw new \InvalidArgumentException('Не удалось декодировать изображение.');
        }

        $scale = min(400 / $width, 400 / $height, 1);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $thumbnail = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($thumbnail === false) {
            throw new \RuntimeException('Не удалось создать миниатюру.');
        }

        if ($mimeType !== 'image/jpeg') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 0, 0, 0, 127);
            imagefilledrectangle($thumbnail, 0, 0, $targetWidth, $targetHeight, $transparent);
        } else {
            $white = imagecolorallocate($thumbnail, 255, 255, 255);
            imagefilledrectangle($thumbnail, 0, 0, $targetWidth, $targetHeight, $white);
        }

        imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'bizflow-thumb-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Не удалось создать временный файл миниатюры.');
        }

        $saved = match ($mimeType) {
            'image/jpeg' => imagejpeg($thumbnail, $temporaryPath, 88),
            'image/png' => imagepng($thumbnail, $temporaryPath, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($thumbnail, $temporaryPath, 85) : false,
            default => false,
        };
        if (!$saved) {
            @unlink($temporaryPath);
            throw new \RuntimeException('Не удалось записать миниатюру. Проверьте поддержку формата в GD.');
        }

        return $temporaryPath;
    }
}
