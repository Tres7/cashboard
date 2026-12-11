<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link resource categories to resources';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE resource_categories ALTER COLUMN resource_id TYPE UUID USING resource_id::uuid');
        $this->addSql(
            'ALTER TABLE resource_categories ADD CONSTRAINT FK_5AEB01EE89329D25'
            .' FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE NOT DEFERRABLE',
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE resource_categories DROP CONSTRAINT FK_5AEB01EE89329D25');
        $this->addSql('ALTER TABLE resource_categories ALTER COLUMN resource_id TYPE VARCHAR(255) USING resource_id::text');
    }
}
