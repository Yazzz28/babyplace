<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217223500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'administration.social_number: 15 characters, as mapped (column created at 255 in some databases)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE administration CHANGE social_number social_number VARCHAR(15) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE administration CHANGE social_number social_number VARCHAR(255) DEFAULT NULL');
    }
}
