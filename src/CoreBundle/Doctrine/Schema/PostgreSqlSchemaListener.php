<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Doctrine\Schema;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;
use LogicException;

/** PostgreSQL schema naming rules for LiveLMS's generated indexes. */
#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class PostgreSqlSchemaListener
{
    private const GENERATED_INDEX_NAME = '/^(idx|uniq)_[0-9a-f]{8,}$/i';

    /**
     * Identity fields that use the native PostgreSQL CITEXT type in entity metadata.
     *
     * @var array<string, list<string>>
     */
    public const IDENTITY_COLUMNS = [
        'user' => ['username', 'username_canonical', 'email', 'email_canonical', 'official_code'],
        'course' => ['code', 'visual_code'],
        'course_category' => ['code'],
        'course_request' => ['code', 'visual_code'],
        'session' => ['title'],
        'extra_field' => ['variable'],
        'access_url' => ['url'],
    ];

    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $platform = $args->getEntityManager()->getConnection()->getDatabasePlatform();
        self::adapt($args->getSchema(), $platform);
    }

    public static function adapt(Schema $schema, AbstractPlatform $platform): int
    {
        if (!$platform instanceof PostgreSQLPlatform) {
            throw new LogicException('LiveLMS schema generation requires PostgreSQL.');
        }

        return self::normalizeIndexNames($schema, $platform->getMaxIdentifierLength());
    }

    public static function indexName(string $table, string $index, bool $unique, int $maxLength): string
    {
        $prefix = ($unique ? 'uniq_' : 'idx_').$table.'_';
        $name = strtolower($index);
        if (str_starts_with($name, strtolower($prefix))) {
            $candidate = $name;
        } elseif (1 === preg_match(self::GENERATED_INDEX_NAME, $name)) {
            $candidate = $name;
        } else {
            $candidate = $prefix.$name;
        }

        if (\strlen($candidate) <= $maxLength) {
            return $candidate;
        }

        return substr($candidate, 0, $maxLength - 9).'_'.substr(hash('sha256', $candidate), 0, 8);
    }

    private static function normalizeIndexNames(Schema $schema, int $maxLength): int
    {
        $changed = 0;
        foreach ($schema->getTables() as $table) {
            $tableName = $table->getName();
            foreach ($table->getIndexes() as $index) {
                if ($index->isPrimary()) {
                    continue;
                }

                $name = $index->getName();
                $newName = self::indexName($tableName, $name, $index->isUnique(), $maxLength);
                if ($name === $newName) {
                    continue;
                }

                $table->renameIndex($name, $newName);
                ++$changed;
            }
        }

        return $changed;
    }
}
