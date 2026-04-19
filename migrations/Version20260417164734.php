<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417164734 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add collection entity and monster FK';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE collection (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, copyright VARCHAR(500) DEFAULT NULL, license VARCHAR(100) DEFAULT NULL, color VARCHAR(7) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE monster ADD collection_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE monster ADD CONSTRAINT FK_monster_collection FOREIGN KEY (collection_id) REFERENCES collection (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_monster_collection ON monster (collection_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE monster DROP FOREIGN KEY FK_monster_collection');
        $this->addSql('DROP INDEX IDX_monster_collection ON monster');
        $this->addSql('ALTER TABLE monster DROP collection_id');
        $this->addSql('DROP TABLE collection');
    }
}
