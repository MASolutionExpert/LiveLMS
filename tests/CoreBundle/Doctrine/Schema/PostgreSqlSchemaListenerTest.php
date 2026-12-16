<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Doctrine\Schema;

use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use LiveLMS\CoreBundle\Doctrine\Schema\PostgreSqlSchemaListener;
use LogicException;
use PHPUnit\Framework\TestCase;

/** PostgreSQL's identifier namespace and naming limits are enforced at schema generation. */
final class PostgreSqlSchemaListenerTest extends TestCase
{
    public function testExplicitAndGeneratedIndexesUseStablePostgreSqlNames(): void
    {
        $schema = new Schema();
        $table = $schema->createTable('course');
        $table->addColumn('id', 'integer');
        $table->addColumn('code', 'string');
        $table->addColumn('title', 'string');
        $table->setPrimaryKey(['id']);
        $table->addIndex(['title'], 'title');
        $table->addUniqueIndex(['code'], 'code');
        $table->addIndex(['id'], 'IDX_8A897DDB3FE509D');

        self::assertSame(3, PostgreSqlSchemaListener::adapt($schema, new PostgreSQLPlatform()));

        $indexes = $table->getIndexes();
        self::assertArrayHasKey('idx_course_title', $indexes);
        self::assertArrayHasKey('uniq_course_code', $indexes);
        self::assertArrayHasKey('idx_8a897ddb3fe509d', $indexes);
        self::assertArrayHasKey('primary', $indexes);
    }

    public function testLongIndexNamesAreShortenedDeterministically(): void
    {
        $table = 'c_quiz_question_rel_category_with_a_very_long_table_name';
        $first = PostgreSqlSchemaListener::indexName($table, 'question_id_first', false, 63);
        $second = PostgreSqlSchemaListener::indexName($table, 'question_id_second', false, 63);

        self::assertSame(63, \strlen($first));
        self::assertNotSame($first, $second);
        self::assertSame($first, PostgreSqlSchemaListener::indexName($table, 'question_id_first', false, 63));
    }

    public function testSchemaGenerationRejectsOtherDatabasePlatforms(): void
    {
        $this->expectException(LogicException::class);
        PostgreSqlSchemaListener::adapt(new Schema(), new MySQLPlatform());
    }

    public function testIdentityColumnsAreMappedDirectlyToNativeCitext(): void
    {
        self::assertSame(
            ['username', 'username_canonical', 'email', 'email_canonical', 'official_code'],
            PostgreSqlSchemaListener::IDENTITY_COLUMNS['user']
        );
    }
}
