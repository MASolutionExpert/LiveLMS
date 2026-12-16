<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\Tests\CoreBundle\Helpers;

use Chamilo\CoreBundle\Helpers\PluginSchemaHelper;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use PHPUnit\Framework\TestCase;

/** PostgreSQL-native DDL for plugin-owned tables. */
final class PluginSchemaHelperTest extends TestCase
{
    public function testPostgreSqlUsesNativeBooleanColumnsAndScopedIndexNames(): void
    {
        $ddl = implode(";\n", PluginSchemaHelper::toSql($this->connection(), $this->schema()));

        self::assertStringContainsString('active BOOLEAN DEFAULT false NOT NULL', $ddl);
        self::assertStringContainsString('shared BOOLEAN DEFAULT true NOT NULL', $ddl);
        self::assertStringContainsString('CREATE INDEX idx_plugin_a_idx_user ON plugin_a', $ddl);
        self::assertStringContainsString('CREATE INDEX idx_plugin_b_idx_user ON plugin_b', $ddl);
        self::assertStringNotContainsString('SMALLINT', $ddl);
        self::assertStringNotContainsString('ENGINE', $ddl);
    }

    public function testSessionTableOfTheSessionHandlerIsNeverCreatedNorDropped(): void
    {
        $statements = [
            'CREATE TABLE plugin_a (id SERIAL NOT NULL, PRIMARY KEY(id))',
            'CREATE TABLE php_session (sess_id VARCHAR(128) NOT NULL, PRIMARY KEY(sess_id))',
            'DROP TABLE php_session',
            'DROP TABLE plugin_a',
        ];

        self::assertSame(
            ['CREATE TABLE plugin_a (id SERIAL NOT NULL, PRIMARY KEY(id))', 'DROP TABLE plugin_a'],
            PluginSchemaHelper::withoutSessionTable($statements)
        );
    }

    private function connection(): Connection
    {
        return DriverManager::getConnection(['driver' => 'pdo_pgsql', 'serverVersion' => '14']);
    }

    private function schema(): Schema
    {
        return new Schema([$this->table('plugin_a'), $this->table('plugin_b')]);
    }

    private function table(string $name): Table
    {
        $table = new Table($name);
        $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $table->addColumn('user_id', Types::INTEGER);
        $table->addColumn('active', Types::BOOLEAN, ['default' => false]);
        $table->addColumn('shared', Types::BOOLEAN, ['default' => true]);
        $table->setPrimaryKey(['id']);
        $table->addIndex(['user_id'], 'idx_user');

        return $table;
    }
}
