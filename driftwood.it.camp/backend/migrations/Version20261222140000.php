<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Measured stick length in centimetres';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE product ADD length_cm NUMERIC(4, 1) DEFAULT '0' NOT NULL");

        $rows = json_decode((string) file_get_contents(__DIR__.'/../data/products.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $row) {
            if (!isset($row['length'], $row['slug']) || !is_numeric($row['length'])) {
                continue;
            }
            $this->addSql(
                'UPDATE product SET length_cm = '.$row['length'].' WHERE slug = '.$this->connection->quote($row['slug'])
            );
        }

        $this->addSql('ALTER TABLE product ALTER length_cm DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product DROP length_cm');
    }
}
