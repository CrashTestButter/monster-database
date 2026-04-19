<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260403192000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add credit_name to sprite_pool_item and sprite_credits to monster';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sprite_pool_item ADD credit_name VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE monster ADD sprite_credits JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sprite_pool_item DROP credit_name');
        $this->addSql('ALTER TABLE monster DROP sprite_credits');
    }
}
