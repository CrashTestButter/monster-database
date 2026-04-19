<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260418184547 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add difficulty_rating (dr) column to monster, backfill from stats';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE collection CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE monster ADD dr SMALLINT NOT NULL DEFAULT 1');
        // Backfill: log-normalized to Lufia 2 anchors (Moth=3.831, No Core=7.800), floor 1, no ceiling
        $this->addSql(
            'UPDATE monster SET dr = GREATEST(1, ROUND(1 + (LOG(max_hp * 0.4 + atk * 1.5 + def + agi * 0.5) - 3.831) / (7.800 - 3.831) * 29))'
            . ' WHERE max_hp * 0.4 + atk * 1.5 + def + agi * 0.5 > 0'
        );
        $this->addSql('CREATE INDEX idx_monster_dr ON monster (dr)');
        $this->addSql('ALTER TABLE monster RENAME INDEX idx_monster_collection TO IDX_245EC6F4514956FD');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE collection CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('DROP INDEX idx_monster_dr ON monster');
        $this->addSql('ALTER TABLE monster DROP dr');
        $this->addSql('ALTER TABLE monster RENAME INDEX idx_245ec6f4514956fd TO IDX_monster_collection');
    }
}
