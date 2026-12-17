<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217172246 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Team member photo is optional';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE team CHANGE photo photo VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE team CHANGE photo photo VARCHAR(255) NOT NULL');
    }
}
