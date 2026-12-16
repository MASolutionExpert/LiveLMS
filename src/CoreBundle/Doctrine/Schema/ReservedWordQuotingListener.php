<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Doctrine\Schema;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadata;
use LogicException;

/** Quotes reserved PostgreSQL identifiers in ORM metadata before SQL is generated. */
#[AsDoctrineListener(event: Events::loadClassMetadata)]
final class ReservedWordQuotingListener
{
    public function loadClassMetadata(LoadClassMetadataEventArgs $args): void
    {
        self::quote($args->getClassMetadata(), $args->getEntityManager()->getConnection()->getDatabasePlatform());
    }

    public static function quote(ClassMetadata $metadata, AbstractPlatform $platform): void
    {
        if (!$platform instanceof PostgreSQLPlatform) {
            throw new LogicException('LiveLMS ORM metadata must be used with PostgreSQL.');
        }

        $keywords = $platform->getReservedKeywordsList();

        if (!$metadata->isMappedSuperclass && !$metadata->isEmbeddedClass) {
            $table = $metadata->table['name'] ?? null;
            if (\is_string($table) && '' !== $table && $keywords->isKeyword($table)) {
                $metadata->table['quoted'] = true;
            }
        }

        foreach ($metadata->fieldMappings as $mapping) {
            if (isset($mapping->columnName) && $keywords->isKeyword($mapping->columnName)) {
                $mapping->quoted = true;
            }
        }

        foreach ($metadata->associationMappings as $association) {
            foreach ($association->joinColumns ?? [] as $joinColumn) {
                if ($keywords->isKeyword($joinColumn->name)) {
                    $joinColumn->quoted = true;
                }
            }
            $joinTable = $association->joinTable ?? null;
            if (null !== $joinTable) {
                if ($keywords->isKeyword($joinTable->name)) {
                    $joinTable->quoted = true;
                }
                foreach (array_merge($joinTable->joinColumns, $joinTable->inverseJoinColumns) as $joinColumn) {
                    if ($keywords->isKeyword($joinColumn->name)) {
                        $joinColumn->quoted = true;
                    }
                }
            }
        }
    }
}
