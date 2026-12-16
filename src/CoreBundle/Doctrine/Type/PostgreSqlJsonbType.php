<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\JsonType;
use LogicException;

/**
 * Native PostgreSQL JSONB mapping for LiveLMS's structured application data.
 *
 * Values are encoded and decoded by Doctrine's JSON implementation. PostgreSQL stores them as JSONB,
 * so JSON operators, containment queries and GIN indexes remain available to application code.
 */
final class PostgreSqlJsonbType extends JsonType
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        if (!$platform instanceof PostgreSQLPlatform) {
            throw new LogicException('LiveLMS requires PostgreSQL for JSONB columns.');
        }

        $column['jsonb'] = true;

        return $platform->getJsonTypeDeclarationSQL($column);
    }
}
