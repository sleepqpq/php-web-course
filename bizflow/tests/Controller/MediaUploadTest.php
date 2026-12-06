<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Media;
use App\Entity\Product;
use App\Entity\User;
use App\Repository\MediaRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Service\MediaStorage;
use App\Tests\Support\AuthenticatedWebTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class MediaUploadTest extends AuthenticatedWebTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAABAAAAAMCAIAAADkharWAAAAF0lEQVR4nGOUS1nFQApgIkn1qIYRpAEAzCYBRNiBFfoAAAAASUVORK5CYII=';
    private const JPEG = '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAMABADASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDlqKKK+qPmz//Z';

    private KernelBrowser $client;
    private Connection $connection;
    private ?string $temporaryFile = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $this->client->disableReboot();
        $this->connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        if ($this->temporaryFile !== null && is_file($this->temporaryFile)) {
            @unlink($this->temporaryFile);
        }
        parent::tearDown();
    }

    public function testValidPngIsSavedWithChecksumAndThumbnail(): void
    {
        $response = $this->upload($this->uploadedFile(base64_decode(self::PNG, true), 'work-photo.png', 'image/png'));

        self::assertResponseStatusCodeSame(201);
        $json = $this->jsonResponse();
        self::assertArrayHasKey('id', $json['data']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $json['data']['checksum']);
        self::assertSame('image/png', $json['data']['mimeType']);
        $media = static::getContainer()->get(MediaRepository::class)->find($json['data']['id']);
        self::assertInstanceOf(Media::class, $media);
        self::assertNotSame($media->getStorageKey(), $media->getThumbnailStorageKey());
    }

    public function testValidJpegIsAccepted(): void
    {
        $this->upload($this->uploadedFile(base64_decode(self::JPEG, true), 'camera.jpg', 'image/jpeg'));
        self::assertResponseStatusCodeSame(201);
        self::assertSame('image/jpeg', $this->jsonResponse()['data']['mimeType']);
    }

    public function testFileLargerThanFiveMegabytesIsRejected(): void
    {
        $this->temporaryFile = tempnam(sys_get_temp_dir(), 'bizflow-large-');
        self::assertNotFalse($this->temporaryFile);
        file_put_contents($this->temporaryFile, str_repeat('x', 5_000_001));
        $file = new UploadedFile($this->temporaryFile, 'large.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);

        $this->upload($file);

        self::assertResponseStatusCodeSame(422);
    }

    public function testUnknownMimeTypeIsRejected(): void
    {
        $this->upload($this->uploadedFile('plain text, not an image', 'document.txt', 'text/plain'));

        self::assertResponseStatusCodeSame(422);
    }

    public function testTextFileRenamedToJpegIsRejected(): void
    {
        $this->upload($this->uploadedFile('<html><script>alert(1)</script></html>', 'photo.jpg', 'image/jpeg'));

        self::assertResponseStatusCodeSame(422);
    }

    public function testSvgWithScriptIsRejected(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $this->upload($this->uploadedFile($svg, 'active.svg', 'image/svg+xml'));

        self::assertResponseStatusCodeSame(422);
    }

    public function testTraversalAndDoubleExtensionNamesNeverBecomeStorageKeys(): void
    {
        $this->upload($this->uploadedFile(base64_decode(self::PNG, true), '../../shell.php.jpg', 'image/png'));

        self::assertResponseStatusCodeSame(201);
        $json = $this->jsonResponse();
        $media = static::getContainer()->get(MediaRepository::class)->find($json['data']['id']);
        self::assertInstanceOf(Media::class, $media);
        self::assertDoesNotMatchRegularExpression('/\.\.|\\\\|shell|php/i', $media->getStorageKey());
        self::assertSame('shell.php.jpg', $media->getOriginalName());
    }

    public function testDeleteRemovesMediaRecordAndReturns204(): void
    {
        $this->upload($this->uploadedFile(base64_decode(self::PNG, true), 'delete-me.png', 'image/png'));
        self::assertResponseStatusCodeSame(201);
        $id = $this->jsonResponse()['data']['id'];
        $token = $this->csrfToken('media_delete_' . $id);

        $this->client->request('DELETE', '/media/' . $id, [], [], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(204);
        self::assertNull(static::getContainer()->get(MediaRepository::class)->find($id));
    }

    public function testMissingMediaReturns404(): void
    {
        $this->client->request('GET', '/media/99999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testUserWithoutManagerRoleCannotUploadMedia(): void
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'user@bizflow.local']);
        self::assertInstanceOf(User::class, $user);
        $this->client->loginUser($user);
        $this->client->request('POST', '/products/1/media');

        self::assertResponseStatusCodeSame(403);
    }

    public function testStorageFailureDoesNotPersistMediaEntity(): void
    {
        $this->client->request('GET', '/products');
        $product = static::getContainer()->get(ProductRepository::class)->findOneBy(['sku' => 'WORK-001']);
        self::assertInstanceOf(Product::class, $product);

        $storage = $this->createMock(FilesystemOperator::class);
        $storage->expects(self::once())
            ->method('writeStream')
            ->willThrowException(new \RuntimeException('simulated storage error'));
        $storage->method('delete');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $beforeCount = static::getContainer()->get(MediaRepository::class)->count([]);
        $service = new MediaStorage($storage, $entityManager, static::getContainer()->get(LoggerInterface::class));
        $file = $this->uploadedFile(base64_decode(self::PNG, true), 'write-fails.png', 'image/png');

        try {
            $service->store($file, $product, null);
            self::fail('Ожидалась ошибка хранилища.');
        } catch (\RuntimeException $exception) {
            self::assertSame('simulated storage error', $exception->getMessage());
        }

        self::assertSame($beforeCount, static::getContainer()->get(MediaRepository::class)->count([]));
    }

    public function testZeroByteFileIsRejected(): void
    {
        $this->upload($this->uploadedFile('', 'empty.png', 'image/png'));

        self::assertResponseStatusCodeSame(422);
    }

    public function testImageWiderThanSixThousandPixelsIsRejected(): void
    {
        $this->temporaryFile = tempnam(sys_get_temp_dir(), 'bizflow-wide-');
        self::assertNotFalse($this->temporaryFile);
        $image = imagecreatetruecolor(6001, 1);
        self::assertNotFalse($image);
        imagepng($image, $this->temporaryFile);
        $file = new UploadedFile($this->temporaryFile, 'too-wide.png', 'image/png', UPLOAD_ERR_OK, true);

        $this->upload($file);

        self::assertResponseStatusCodeSame(422);
    }

    public function testSalesUserCannotDeleteAnotherUsersMedia(): void
    {
        $this->upload($this->uploadedFile(base64_decode(self::PNG, true), 'manager-file.png', 'image/png'));
        self::assertResponseStatusCodeSame(201);
        $id = $this->jsonResponse()['data']['id'];
        $salesUser = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'sales@bizflow.local']);
        self::assertInstanceOf(User::class, $salesUser);
        $this->client->loginUser($salesUser);
        $token = $this->csrfToken('media_delete_' . $id);

        $this->client->request('DELETE', '/media/' . $id, [], [], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteWithoutCsrfTokenIsRejected(): void
    {
        $this->upload($this->uploadedFile(base64_decode(self::PNG, true), 'csrf-delete.png', 'image/png'));
        self::assertResponseStatusCodeSame(201);
        $id = $this->jsonResponse()['data']['id'];

        $this->client->request('DELETE', '/media/' . $id);

        self::assertResponseStatusCodeSame(403);
    }

    public function testValidWebpIsAccepted(): void
    {
        if (!function_exists('imagewebp')) {
            self::markTestSkipped('GD без поддержки WebP.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'bizflow-webp-');
        self::assertNotFalse($tmp);
        $image = imagecreatetruecolor(4, 4);
        self::assertNotFalse($image);
        self::assertTrue(imagewebp($image, $tmp, 80));
        $this->temporaryFile = $tmp;
        $file = new UploadedFile($tmp, 'photo.webp', 'image/webp', UPLOAD_ERR_OK, true);

        $this->upload($file);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('image/webp', $this->jsonResponse()['data']['mimeType']);
    }
    private function csrfToken(string $tokenId): string
    {
        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        $request = $this->client->getRequest();
        $stack = static::getContainer()->get('request_stack');
        $stack->push($request);
        try {
            $token = static::getContainer()->get(CsrfTokenManagerInterface::class)->getToken($tokenId)->getValue();
            $request->getSession()->save();
        } finally {
            $stack->pop();
        }

        return $token;
    }

    private function upload(UploadedFile $file): void
    {
        $crawler = $this->client->request('GET', '/products');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('.media-upload-form form')->first();
        self::assertGreaterThan(0, $form->count(), 'На странице должен быть виден upload form для менеджера.');
        $action = $form->attr('action');
        $token = $form->filter('input[name="media[_token]"]')->attr('value');
        self::assertIsString($action);
        self::assertIsString($token);

        $this->client->request('POST', $action, ['media' => ['_token' => $token]], [
            'media' => ['file' => $file],
        ], ['HTTP_ACCEPT' => 'application/json']);
    }

    private function uploadedFile(string $contents, string $clientName, string $mimeType): UploadedFile
    {
        $this->temporaryFile = tempnam(sys_get_temp_dir(), 'bizflow-upload-');
        self::assertNotFalse($this->temporaryFile);
        file_put_contents($this->temporaryFile, $contents);

        return new UploadedFile($this->temporaryFile, $clientName, $mimeType, UPLOAD_ERR_OK, true);
    }

    /** @return array<string, mixed> */
    private function jsonResponse(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertIsString($content);
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        return $decoded;
    }
}
