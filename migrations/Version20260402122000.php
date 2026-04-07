<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260402122000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create note table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('note');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->addColumn('title', 'string', ['length' => 255]);
        $table->addColumn('content', 'text');
        $table->addColumn('created_at', 'datetime_immutable');
        $table->setPrimaryKey(['id']);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE note');
    }
}
