<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260403190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create sprite_pool_item table for shared sprite contributions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE sprite_pool_item (id INT AUTO_INCREMENT NOT NULL, filename VARCHAR(255) NOT NULL, original_name VARCHAR(255) NOT NULL, width INT NOT NULL, height INT NOT NULL, license VARCHAR(20) NOT NULL, shared TINYINT NOT NULL, session_token VARCHAR(64) NOT NULL, expires_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, claimed_by_id INT DEFAULT NULL, INDEX IDX_AF424C8FF67E7A38 (claimed_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE sprite_pool_item ADD CONSTRAINT FK_AF424C8FF67E7A38 FOREIGN KEY (claimed_by_id) REFERENCES monster (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sprite_pool_item DROP FOREIGN KEY FK_AF424C8FF67E7A38');
        $this->addSql('DROP TABLE sprite_pool_item');
    }
}
