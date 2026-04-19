<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Collection as MonsterCollection;
use App\Repository\MonsterRepository;
use App\Service\DifficultyRatingCalculator;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MonsterRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: 'monster')]
#[ORM\Index(name: 'idx_monster_location', columns: ['location'])]
#[ORM\Index(name: 'idx_monster_dr', columns: ['dr'])]
class Monster
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $name = '';

    // --- RMMZ Stats ---
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $level = 1;

    #[ORM\Column(length: 100, name: 'class_name')]
    #[Assert\Length(max: 100)]
    private string $className = '';

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $xp = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $hp = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $maxHp = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $mp = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $maxMp = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $tp = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $maxTp = 100;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $atk = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $def = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $mat = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $mdf = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $agi = 1;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $luk = 1;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    private int $hit = 95;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    private int $eva = 5;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    private int $cri = 4;

    #[ORM\Column(type: 'smallint')]
    private int $dr = 1;

    // --- Extra Metadata ---
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $gold = 0;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $itemsDropped = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $location = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $specialAttacks = null;

    // --- Static Sprites ---
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $spriteBattle = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $spriteDungeon = null;

    // --- Sprite Sheet (animated) ---
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $spriteSheet = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $spriteMeta = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $spriteCredits = null;

    // --- Collection ---
    #[ORM\ManyToOne(targetEntity: MonsterCollection::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?MonsterCollection $collection = null;

    // --- Timestamps ---
    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->dr = DifficultyRatingCalculator::compute($this->maxHp, $this->atk, $this->def, $this->agi);
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
        $this->dr = DifficultyRatingCalculator::compute($this->maxHp, $this->atk, $this->def, $this->agi);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function setLevel(int $level): static
    {
        $this->level = $level;
        return $this;
    }

    public function getClassName(): string
    {
        return $this->className;
    }

    public function setClassName(string $className): static
    {
        $this->className = $className;
        return $this;
    }

    public function getXp(): int
    {
        return $this->xp;
    }

    public function setXp(int $xp): static
    {
        $this->xp = $xp;
        return $this;
    }

    public function getHp(): int
    {
        return $this->hp;
    }

    public function setHp(int $hp): static
    {
        $this->hp = $hp;
        return $this;
    }

    public function getMaxHp(): int
    {
        return $this->maxHp;
    }

    public function setMaxHp(int $maxHp): static
    {
        $this->maxHp = $maxHp;
        return $this;
    }

    public function getMp(): int
    {
        return $this->mp;
    }

    public function setMp(int $mp): static
    {
        $this->mp = $mp;
        return $this;
    }

    public function getMaxMp(): int
    {
        return $this->maxMp;
    }

    public function setMaxMp(int $maxMp): static
    {
        $this->maxMp = $maxMp;
        return $this;
    }

    public function getTp(): int
    {
        return $this->tp;
    }

    public function setTp(int $tp): static
    {
        $this->tp = $tp;
        return $this;
    }

    public function getMaxTp(): int
    {
        return $this->maxTp;
    }

    public function setMaxTp(int $maxTp): static
    {
        $this->maxTp = $maxTp;
        return $this;
    }

    public function getAtk(): int
    {
        return $this->atk;
    }

    public function setAtk(int $atk): static
    {
        $this->atk = $atk;
        return $this;
    }

    public function getDef(): int
    {
        return $this->def;
    }

    public function setDef(int $def): static
    {
        $this->def = $def;
        return $this;
    }

    public function getMat(): int
    {
        return $this->mat;
    }

    public function setMat(int $mat): static
    {
        $this->mat = $mat;
        return $this;
    }

    public function getMdf(): int
    {
        return $this->mdf;
    }

    public function setMdf(int $mdf): static
    {
        $this->mdf = $mdf;
        return $this;
    }

    public function getAgi(): int
    {
        return $this->agi;
    }

    public function setAgi(int $agi): static
    {
        $this->agi = $agi;
        return $this;
    }

    public function getLuk(): int
    {
        return $this->luk;
    }

    public function setLuk(int $luk): static
    {
        $this->luk = $luk;
        return $this;
    }

    public function getHit(): int
    {
        return $this->hit;
    }

    public function setHit(int $hit): static
    {
        $this->hit = $hit;
        return $this;
    }

    public function getEva(): int
    {
        return $this->eva;
    }

    public function setEva(int $eva): static
    {
        $this->eva = $eva;
        return $this;
    }

    public function getCri(): int
    {
        return $this->cri;
    }

    public function setCri(int $cri): static
    {
        $this->cri = $cri;
        return $this;
    }

    public function getDr(): int
    {
        return $this->dr;
    }

    public function getGold(): int
    {
        return $this->gold;
    }

    public function setGold(int $gold): static
    {
        $this->gold = $gold;
        return $this;
    }

    public function getItemsDropped(): ?array
    {
        return $this->itemsDropped;
    }

    public function setItemsDropped(?array $itemsDropped): static
    {
        $this->itemsDropped = $itemsDropped;
        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = ($location !== null && $location !== '') ? $location : null;
        return $this;
    }

    public function getSpecialAttacks(): ?array
    {
        return $this->specialAttacks;
    }

    public function setSpecialAttacks(?array $specialAttacks): static
    {
        $this->specialAttacks = $specialAttacks;
        return $this;
    }

    public function getSpriteBattle(): ?string
    {
        return $this->spriteBattle;
    }

    public function setSpriteBattle(?string $spriteBattle): static
    {
        $this->spriteBattle = $spriteBattle;
        return $this;
    }

    public function getSpriteDungeon(): ?string
    {
        return $this->spriteDungeon;
    }

    public function setSpriteDungeon(?string $spriteDungeon): static
    {
        $this->spriteDungeon = $spriteDungeon;
        return $this;
    }

    public function getSpriteSheet(): ?string
    {
        return $this->spriteSheet;
    }

    public function setSpriteSheet(?string $spriteSheet): static
    {
        $this->spriteSheet = $spriteSheet;
        return $this;
    }

    public function getSpriteMeta(): ?array
    {
        return $this->spriteMeta;
    }

    public function setSpriteMeta(?array $spriteMeta): static
    {
        $this->spriteMeta = $spriteMeta;
        return $this;
    }

    public function getSpriteCredits(): ?array
    {
        return $this->spriteCredits;
    }

    public function setSpriteCredits(?array $spriteCredits): static
    {
        $this->spriteCredits = $spriteCredits;
        return $this;
    }

    public function setSpriteCredit(string $type, string $name, string $license): static
    {
        $credits = $this->spriteCredits ?? [];
        $credits[$type] = ['name' => $name, 'license' => $license];
        $this->spriteCredits = $credits;
        return $this;
    }

    public function getCollection(): ?MonsterCollection { return $this->collection; }
    public function setCollection(?MonsterCollection $collection): static { $this->collection = $collection; return $this; }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
