<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Product legend';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product ADD legend VARCHAR(500) DEFAULT \'\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product DROP legend');
    }
}
