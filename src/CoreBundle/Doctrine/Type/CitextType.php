<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\StringType;
use LogicException;

/** Native PostgreSQL case-insensitive text for account identifiers and canonical codes. */
final class CitextType extends StringType
{
    public const NAME = 'citext';

    public function getName(): string
    {
        return self::NAME;
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        if (!$platform instanceof PostgreSQLPlatform) {
            throw new LogicException('LiveLMS requires PostgreSQL CITEXT for identity columns.');
        }

        return 'CITEXT';
    }
}
