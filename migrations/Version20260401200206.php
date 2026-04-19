<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260401200206 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE monster (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, level INT NOT NULL, class_name VARCHAR(100) NOT NULL, xp INT NOT NULL, hp INT NOT NULL, max_hp INT NOT NULL, mp INT NOT NULL, max_mp INT NOT NULL, tp INT NOT NULL, max_tp INT NOT NULL, atk INT NOT NULL, def INT NOT NULL, mat INT NOT NULL, mdf INT NOT NULL, agi INT NOT NULL, luk INT NOT NULL, hit INT NOT NULL, eva INT NOT NULL, cri INT NOT NULL, gold INT NOT NULL, items_dropped JSON DEFAULT NULL, location VARCHAR(500) DEFAULT NULL, special_attacks JSON DEFAULT NULL, sprite_battle VARCHAR(255) DEFAULT NULL, sprite_dungeon VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_245EC6F45E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE monster');
    }
}
