<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MediaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\String\UnicodeString;

#[OA\Schema(
    schema: 'Media',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'originalName', type: 'string'),
        new OA\Property(property: 'mimeType', type: 'string'),
        new OA\Property(property: 'size', type: 'integer'),
        new OA\Property(property: 'checksum', type: 'string'),
        new OA\Property(property: 'width', type: 'integer'),
        new OA\Property(property: 'height', type: 'integer'),
    ],
)]
#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ORM\Table(name: 'app_media')]
#[ORM\UniqueConstraint(name: 'uniq_app_media_storage_key', columns: ['storage_key'])]
#[ORM\UniqueConstraint(name: 'uniq_app_media_thumbnail_key', columns: ['thumbnail_storage_key'])]
#[ORM\Index(name: 'idx_app_media_product', columns: ['product_id'])]
#[ORM\Index(name: 'idx_app_media_uploaded_by', columns: ['uploaded_by_id'])]
class Media
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'storage_key', length: 100)]
    private string $storageKey;

    #[ORM\Column(name: 'thumbnail_storage_key', length: 100)]
    private string $thumbnailStorageKey;

    #[ORM\Column(name: 'original_name', length: 255)]
    private string $originalName;

    #[ORM\Column(name: 'mime_type', length: 100)]
    private string $mimeType;

    #[ORM\Column(options: ['unsigned' => true])]
    private int $size;

    #[ORM\Column(length: 64)]
    private string $checksum;

    #[ORM\Column]
    private int $width;

    #[ORM\Column]
    private int $height;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'uploaded_by_id', nullable: true, onDelete: 'SET NULL', foreignKeyName: 'FK_APP_MEDIA_UPLOADER')]
    private ?User $uploadedBy;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'FK_APP_MEDIA_PRODUCT')]
    private Product $product;

    public function __construct(
        string $storageKey,
        string $thumbnailStorageKey,
        string $originalName,
        string $mimeType,
        int $size,
        string $checksum,
        int $width,
        int $height,
        Product $product,
        ?User $uploadedBy,
    ) {
        $this->storageKey = $storageKey;
        $this->thumbnailStorageKey = $thumbnailStorageKey;
        $this->originalName = (new UnicodeString($originalName))->slice(0, 255)->toString();
        $this->mimeType = $mimeType;
        $this->size = $size;
        $this->checksum = $checksum;
        $this->width = $width;
        $this->height = $height;
        $this->product = $product;
        $this->uploadedBy = $uploadedBy;
        $this->createdAt = new \DateTimeImmutable();
    }

    #[Groups(['media:read'])]
    public function getId(): ?int { return $this->id; }
    public function getStorageKey(): string { return $this->storageKey; }
    public function getThumbnailStorageKey(): string { return $this->thumbnailStorageKey; }
    #[Groups(['media:read'])]
    public function getOriginalName(): string { return $this->originalName; }
    #[Groups(['media:read'])]
    public function getMimeType(): string { return $this->mimeType; }
    #[Groups(['media:read'])]
    public function getSize(): int { return $this->size; }
    #[Groups(['media:read'])]
    public function getChecksum(): string { return $this->checksum; }
    #[Groups(['media:read'])]
    public function getWidth(): int { return $this->width; }
    #[Groups(['media:read'])]
    public function getHeight(): int { return $this->height; }
    #[Groups(['media:read'])]
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUploadedBy(): ?User { return $this->uploadedBy; }
    public function getProduct(): Product { return $this->product; }
}
