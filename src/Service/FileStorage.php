<?php

namespace App\Service;

use App\Enum\StorageFolder;
use App\Exception\InvalidFileException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

/**
 * The only code that writes, finds and deletes uploaded files.
 *
 * Forms check files first, to display friendly errors. The checks are repeated here
 * so that no future page can store a dangerous file by forgetting them.
 */
final readonly class FileStorage
{
    public const IMAGE_MAX_BYTES = 2_000_000;
    public const PDF_MAX_BYTES = 10_000_000;
    /** A small file can unpack into a gigantic image and exhaust the memory. */
    public const IMAGE_MAX_SIDE = 4000;
    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const IMAGE_STORED_WIDTH = 1600;

    public function __construct(
        #[Autowire('%app.storage_dir%')]
        private string $storageDir,
        private Filesystem $filesystem,
    ) {
    }

    /** Redraws the image from its pixels: hidden code and metadata, such as GPS positions, are lost. */
    public function storeImage(File $file, StorageFolder $folder): StoredFile
    {
        $this->checkFile($file, self::IMAGE_MIME_TYPES, self::IMAGE_MAX_BYTES);

        $info = @getimagesize($file->getPathname());
        if (false === $info || $info[0] < 1 || $info[1] < 1 || max($info[0], $info[1]) > self::IMAGE_MAX_SIDE) {
            throw new InvalidFileException('The image is unreadable or too large.');
        }

        $source = @imagecreatefromstring($file->getContent());
        if (false === $source) {
            throw new InvalidFileException('The image is damaged.');
        }

        $width = min($info[0], self::IMAGE_STORED_WIDTH);
        $height = max(1, (int) round($info[1] * $width / $info[0]));
        $clean = imagecreatetruecolor($width, $height);
        // JPEG has no transparency: transparent areas become white.
        imagefill($clean, 0, 0, (int) imagecolorallocate($clean, 255, 255, 255));
        imagecopyresampled($clean, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);

        $temporary = $this->filesystem->tempnam(sys_get_temp_dir(), 'image');
        try {
            if (!imagejpeg($clean, $temporary, 85)) {
                throw new InvalidFileException('The image could not be converted.');
            }

            return $this->write($temporary, $folder, 'jpg');
        } finally {
            $this->filesystem->remove($temporary);
        }
    }

    public function storePdf(File $file, StorageFolder $folder): StoredFile
    {
        $this->checkFile($file, ['application/pdf'], self::PDF_MAX_BYTES);

        return $this->write($file->getPathname(), $folder, 'pdf');
    }

    /** @throws InvalidFileException when the file does not exist */
    public function path(StorageFolder $folder, string $filename): string
    {
        $path = $this->buildPath($folder, $filename);
        if (!is_file($path)) {
            throw new InvalidFileException('The file does not exist.');
        }

        return $path;
    }

    public function delete(StorageFolder $folder, string $filename): void
    {
        $this->filesystem->remove($this->buildPath($folder, $filename));
    }

    /** @param list<string> $mimeTypes */
    private function checkFile(File $file, array $mimeTypes, int $maxBytes): void
    {
        // getMimeType() reads the content. The name and the type sent by the browser prove nothing.
        if (!\in_array($file->getMimeType(), $mimeTypes, true)) {
            throw new InvalidFileException('This type of file is not accepted.');
        }
        if ($file->getSize() > $maxBytes) {
            throw new InvalidFileException('The file is too large.');
        }
    }

    private function write(string $source, StorageFolder $folder, string $extension): StoredFile
    {
        // The original name is never used. This one cannot be guessed.
        $filename = bin2hex(random_bytes(16)).'.'.$extension;
        $path = $this->buildPath($folder, $filename);
        $this->filesystem->copy($source, $path);

        return new StoredFile($filename, (string) hash_file('sha256', $path), (int) filesize($path));
    }

    private function buildPath(StorageFolder $folder, string $filename): string
    {
        // Accepts only names created by write(), so "../../.env" can never become a path.
        if (1 !== preg_match('/^[0-9a-f]{32}\.(jpg|pdf)$/D', $filename)) {
            throw new InvalidFileException('This file name is not valid.');
        }

        return $this->storageDir.'/'.$folder->value.'/'.$filename;
    }
}
