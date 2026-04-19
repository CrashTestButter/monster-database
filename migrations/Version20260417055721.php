<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417055721 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add index on monster.location for filter queries';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_monster_location ON monster (location)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_monster_location ON monster');
    }
}
