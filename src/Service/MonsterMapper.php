<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Monster;
use App\Repository\CollectionRepository;

class MonsterMapper
{
    public function __construct(
        private readonly SpriteMetaValidator $spriteMetaValidator,
        private readonly CollectionMapper $collectionMapper,
        private readonly CollectionRepository $collectionRepo,
    ) {}

    public function toApiArray(Monster $monster, string $version = 'v2'): array
    {
        $data = [
            'id' => $monster->getId(),
            'name' => $monster->getName(),
            'dr' => $monster->getDr(),
            'rmmz' => [
                'level' => $monster->getLevel(),
                'class' => $monster->getClassName(),
                'xp' => $monster->getXp(),
                'hp' => $monster->getHp(),
                'maxHp' => $monster->getMaxHp(),
                'mp' => $monster->getMp(),
                'maxMp' => $monster->getMaxMp(),
                'tp' => $monster->getTp(),
                'maxTp' => $monster->getMaxTp(),
                'atk' => $monster->getAtk(),
                'def' => $monster->getDef(),
                'mat' => $monster->getMat(),
                'mdf' => $monster->getMdf(),
                'agi' => $monster->getAgi(),
                'luk' => $monster->getLuk(),
                'hit' => $monster->getHit(),
                'eva' => $monster->getEva(),
                'cri' => $monster->getCri(),
            ],
            'meta' => [
                'gold' => $monster->getGold(),
                'itemsDropped' => $monster->getItemsDropped() ?? [],
                'location' => $monster->getLocation(),
                'specialAttacks' => $monster->getSpecialAttacks() ?? [],
            ],
            'sprites' => [
                'battle' => $monster->getSpriteBattle() ? '/api/v2/monsters/' . $monster->getId() . '/sprite/battle' : null,
                'dungeon' => $monster->getSpriteDungeon() ? '/api/v2/monsters/' . $monster->getId() . '/sprite/dungeon' : null,
                'sheet' => $monster->getSpriteSheet() ? '/api/v2/monsters/' . $monster->getId() . '/sprite/sheet' : null,
                'meta' => $monster->getSpriteMeta(),
                'credits' => $monster->getSpriteCredits(),
            ],
            'createdAt' => $monster->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'updatedAt' => $monster->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        ];

        if ($version !== 'v1') {
            $data['collection'] = $monster->getCollection()
                ? $this->collectionMapper->toSummaryArray($monster->getCollection())
                : null;
        }

        return $data;
    }

    public function applyApiData(Monster $monster, array $data): void
    {
        if (isset($data['name'])) {
            $monster->setName($data['name']);
        }

        $rmmz = $data['rmmz'] ?? $data;
        foreach ([
            'level', 'xp', 'hp', 'maxHp', 'mp', 'maxMp', 'tp', 'maxTp',
            'atk', 'def', 'mat', 'mdf', 'agi', 'luk', 'hit', 'eva', 'cri',
        ] as $field) {
            if (isset($rmmz[$field])) {
                $setter = 'set' . ucfirst($field);
                $monster->$setter((int) $rmmz[$field]);
            }
        }
        if (isset($rmmz['class'])) {
            $monster->setClassName((string) $rmmz['class']);
        }

        $meta = $data['meta'] ?? $data;
        if (isset($meta['gold'])) {
            $monster->setGold((int) $meta['gold']);
        }
        if (\array_key_exists('itemsDropped', $meta)) {
            $monster->setItemsDropped($meta['itemsDropped']);
        }
        if (\array_key_exists('location', $meta)) {
            $monster->setLocation($meta['location']);
        }
        if (\array_key_exists('specialAttacks', $meta)) {
            $monster->setSpecialAttacks($meta['specialAttacks']);
        }

        if (\array_key_exists('collection_id', $data)) {
            $collection = $data['collection_id'] !== null
                ? $this->collectionRepo->find((int) $data['collection_id'])
                : null;
            $monster->setCollection($collection);
        }

        $sprites = $data['sprites'] ?? [];
        if (isset($sprites['meta']) && \is_array($sprites['meta'])) {
            if ($this->validateSpriteMeta($sprites['meta']) === null) {
                $monster->setSpriteMeta($sprites['meta']);
            }
        }
    }

    public function validateSpriteMeta(array $meta): ?string
    {
        return $this->spriteMetaValidator->validate($meta);
    }
}
