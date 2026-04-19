<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417164735 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Seed Lufia II collection and assign seeded monsters';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO collection (name, copyright, license, color, created_at) VALUES (
            'Lufia II',
            '© Natsume/Square Enix — personal and educational use only',
            'personal/educational',
            '#8b5cf6',
            NOW()
        )");

        // Assign monsters that have a battle sprite and were seeded (id <= 200 guard).
        // User-created monsters should either have no sprite or have IDs above the seeded range.
        $this->addSql("UPDATE monster
            SET collection_id = (SELECT id FROM collection WHERE name = 'Lufia II' LIMIT 1)
            WHERE sprite_battle IS NOT NULL AND id <= 200");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE monster SET collection_id = NULL
            WHERE collection_id = (SELECT cid FROM (SELECT id AS cid FROM collection WHERE name = 'Lufia II' LIMIT 1) t)");
        $this->addSql("DELETE FROM collection WHERE name = 'Lufia II'");
    }
}
