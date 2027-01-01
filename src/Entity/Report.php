<?php

namespace App\Entity;

use App\Repository\ReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Describes the final PDF. The file itself stays in private storage. */
#[ORM\Entity(repositoryClass: ReportRepository::class)]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** The one-to-one relation creates a unique key: a mission has a single report. */
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Engagement $engagement;

    #[ORM\Column(length: 255, unique: true)]
    private string $storedFilename;

    #[ORM\Column(length: 255)]
    private string $originalName;

    /** Fingerprint of the file, used to detect any later modification. */
    #[ORM\Column(length: 64, options: ['fixed' => true])]
    private string $sha256;

    /** In bytes. */
    #[ORM\Column]
    private int $size;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $uploadedAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $uploadedBy;

    public function __construct(
        Engagement $engagement,
        string $storedFilename,
        string $originalName,
        string $sha256,
        int $size,
        User $uploadedBy,
    ) {
        $this->engagement = $engagement;
        $this->replaceFile($storedFilename, $originalName, $sha256, $size, $uploadedBy);
    }

    /** All file details change together, so the fingerprint always matches the stored file. */
    public function replaceFile(string $storedFilename, string $originalName, string $sha256, int $size, User $uploadedBy): void
    {
        $this->storedFilename = $storedFilename;
        $this->originalName = $originalName;
        $this->sha256 = $sha256;
        $this->size = $size;
        $this->uploadedBy = $uploadedBy;
        $this->uploadedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEngagement(): Engagement
    {
        return $this->engagement;
    }

    public function getStoredFilename(): string
    {
        return $this->storedFilename;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function getSha256(): string
    {
        return $this->sha256;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getUploadedAt(): \DateTimeImmutable
    {
        return $this->uploadedAt;
    }

    public function getUploadedBy(): User
    {
        return $this->uploadedBy;
    }
}
