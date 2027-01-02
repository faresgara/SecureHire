<?php

namespace App\Tests\Functional;

use App\Enum\StorageFolder;
use App\Exception\InvalidFileException;
use App\Service\FileStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

/** SEC-05 */
final class FileStorageTest extends KernelTestCase
{
    private const SAMPLES = __DIR__.'/../../fixtures-files/';

    private FileStorage $storage;
    private Filesystem $filesystem;
    private string $workDir;

    protected function setUp(): void
    {
        $this->storage = self::getContainer()->get(FileStorage::class);
        $this->filesystem = new Filesystem();
        $this->workDir = sys_get_temp_dir().'/securehire-'.bin2hex(random_bytes(4));
        $this->filesystem->mkdir($this->workDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove([$this->workDir, self::getContainer()->getParameter('app.storage_dir')]);
        parent::tearDown();
    }

    public function testStoredNamesAreRandomAndOutsideThePublicFolder(): void
    {
        $first = $this->storage->storePdf(new File(self::SAMPLES.'cv.pdf'), StorageFolder::Cvs);
        $second = $this->storage->storePdf(new File(self::SAMPLES.'cv.pdf'), StorageFolder::Cvs);

        self::assertNotSame($first->filename, $second->filename);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.pdf$/', $first->filename);
        self::assertStringNotContainsString('/public/', str_replace('\\', '/', $this->storage->path(StorageFolder::Cvs, $first->filename)));
        self::assertSame(hash_file('sha256', self::SAMPLES.'cv.pdf'), $first->sha256);
    }

    public function testCodeHiddenInARealImageIsRemoved(): void
    {
        $path = $this->workDir.'/cover.jpg';
        copy(self::SAMPLES.'cover-0.jpg', $path);
        file_put_contents($path, '<?php echo "hello"; ?>', \FILE_APPEND);

        $stored = $this->storage->storeImage(new File($path), StorageFolder::Covers);

        $content = (string) file_get_contents($this->storage->path(StorageFolder::Covers, $stored->filename));
        self::assertStringNotContainsString('<?php', $content);
        self::assertSame('image/jpeg', (new File($this->storage->path(StorageFolder::Covers, $stored->filename)))->getMimeType());
    }

    #[DataProvider('provideDisguisedFiles')]
    public function testDisguisedFilesAreRefused(string $name, string $content): void
    {
        $path = $this->workDir.'/'.$name;
        file_put_contents($path, $content);

        $this->expectException(InvalidFileException::class);
        str_ends_with($name, '.pdf')
            ? $this->storage->storePdf(new File($path), StorageFolder::Brochures)
            : $this->storage->storeImage(new File($path), StorageFolder::Covers);
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideDisguisedFiles(): iterable
    {
        yield 'PHP named .jpg' => ['shell.jpg', '<?php echo "hello";'];
        yield 'PHP named .pdf' => ['shell.pdf', '<?php echo "hello";'];
        yield 'double extension' => ['shell.php.pdf', '<?php echo "hello";'];
        yield 'PHP with an image signature' => ['shell2.jpg', "\xFF\xD8\xFF\xE0".'<?php echo "hello";'];
        yield 'SVG with a script' => ['image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'];
    }

    public function testAGiganticImageIsRefusedBeforeBeingUnpacked(): void
    {
        // A tiny PNG whose header announces 30000 x 30000 pixels: about 3.6 GB once unpacked.
        $header = pack('NNCCCCC', 30000, 30000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$header.pack('N', crc32('IHDR'.$header));
        file_put_contents($this->workDir.'/bomb.png', $png);

        $this->expectException(InvalidFileException::class);
        $this->expectExceptionMessage('too large');
        $this->storage->storeImage(new File($this->workDir.'/bomb.png'), StorageFolder::Covers);
    }

    #[DataProvider('provideForgedNames')]
    public function testForgedNamesNeverReachTheDisk(string $filename): void
    {
        $this->expectException(InvalidFileException::class);
        $this->storage->path(StorageFolder::Covers, $filename);
    }

    /** @return iterable<string, array{string}> */
    public static function provideForgedNames(): iterable
    {
        yield 'parent folder' => ['../../.env'];
        yield 'Windows parent folder' => ['..\\..\\.env'];
        yield 'absolute path' => ['/etc/passwd'];
        yield 'empty' => [''];
        yield 'line break' => [str_repeat('a', 32).".jpg\n"];
    }
}
