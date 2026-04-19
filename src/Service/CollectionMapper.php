<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Collection;

class CollectionMapper
{
    public function toApiArray(Collection $collection): array
    {
        return [
            'id' => $collection->getId(),
            'name' => $collection->getName(),
            'description' => $collection->getDescription(),
            'copyright' => $collection->getCopyright(),
            'license' => $collection->getLicense(),
            'color' => $collection->getColor(),
            'createdAt' => $collection->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    public function toSummaryArray(Collection $collection): array
    {
        return [
            'id' => $collection->getId(),
            'name' => $collection->getName(),
            'copyright' => $collection->getCopyright(),
            'license' => $collection->getLicense(),
            'color' => $collection->getColor(),
        ];
    }

    public function applyApiData(Collection $collection, array $data): void
    {
        if (isset($data['name'])) {
            $collection->setName($data['name']);
        }
        if (\array_key_exists('description', $data)) {
            $collection->setDescription($data['description']);
        }
        if (\array_key_exists('copyright', $data)) {
            $collection->setCopyright($data['copyright']);
        }
        if (\array_key_exists('license', $data)) {
            $collection->setLicense($data['license']);
        }
        if (\array_key_exists('color', $data)) {
            $collection->setColor($data['color']);
        }
    }
}
