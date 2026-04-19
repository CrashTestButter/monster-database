<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SpritePoolItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SpritePoolItemRepository::class)]
#[ORM\HasLifecycleCallbacks]
class SpritePoolItem
{
    public const LICENSE_CC0 = 'cc0';
    public const LICENSE_CC_BY = 'cc-by-4.0';
    public const LICENSES = [self::LICENSE_CC0, self::LICENSE_CC_BY];

    private const PRIVATE_TTL_HOURS = 24;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private string $filename = '';

    #[ORM\Column(length: 255)]
    private string $originalName = '';

    #[ORM\Column]
    #[Assert\Positive]
    private int $width = 0;

    #[ORM\Column]
    #[Assert\Positive]
    private int $height = 0;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::LICENSES)]
    private string $license = self::LICENSE_CC0;

    #[ORM\Column]
    private bool $shared = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $creditName = null;

    #[ORM\Column(length: 64)]
    private string $sessionToken = '';

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\ManyToOne(targetEntity: Monster::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Monster $claimedBy = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function makePrivate(): void
    {
        $this->shared = false;
        $this->expiresAt = new \DateTimeImmutable('+' . self::PRIVATE_TTL_HOURS . ' hours');
    }

    public function makeShared(): void
    {
        $this->shared = true;
        $this->expiresAt = null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt < new \DateTimeImmutable();
    }

    public function isAvailable(): bool
    {
        return !$this->isExpired() && $this->claimedBy === null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function setFilename(string $filename): static
    {
        $this->filename = $filename;
        return $this;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function setOriginalName(string $originalName): static
    {
        $this->originalName = $originalName;
        return $this;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function setWidth(int $width): static
    {
        $this->width = $width;
        return $this;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function setHeight(int $height): static
    {
        $this->height = $height;
        return $this;
    }

    public function getLicense(): string
    {
        return $this->license;
    }

    public function setLicense(string $license): static
    {
        $this->license = $license;
        return $this;
    }

    public function isShared(): bool
    {
        return $this->shared;
    }

    public function getCreditName(): ?string
    {
        return $this->creditName;
    }

    public function setCreditName(?string $creditName): static
    {
        $this->creditName = ($creditName !== null && $creditName !== '') ? $creditName : null;
        return $this;
    }

    public function getSessionToken(): string
    {
        return $this->sessionToken;
    }

    public function setSessionToken(string $sessionToken): static
    {
        $this->sessionToken = $sessionToken;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getClaimedBy(): ?Monster
    {
        return $this->claimedBy;
    }

    public function setClaimedBy(?Monster $claimedBy): static
    {
        $this->claimedBy = $claimedBy;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
