<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211120251 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create user categories and resource categories with scoped name and kind uniqueness';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE resource_categories (
                name TEXT NOT NULL,
                kind TEXT NOT NULL,
                id UUID NOT NULL,
                resource_id VARCHAR(255) NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_resource_categories_resource_name_kind ON resource_categories (resource_id, name, kind)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE user_categories (
                name TEXT NOT NULL,
                kind TEXT NOT NULL,
                id UUID NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                owner_user_id UUID NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX uniq_user_categories_owner_name_kind ON user_categories (owner_user_id, name, kind)
        SQL);
        $this->addSql('CREATE INDEX IDX_9D9480842B18554A ON user_categories (owner_user_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
                user_categories
            ADD
                CONSTRAINT FK_9D9480842B18554A FOREIGN KEY (owner_user_id) REFERENCES "user" (id) NOT DEFERRABLE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user_categories DROP CONSTRAINT FK_9D9480842B18554A');
        $this->addSql('DROP TABLE resource_categories');
        $this->addSql('DROP TABLE user_categories');
    }
}
