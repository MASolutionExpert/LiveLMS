<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Helpers;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The condition "this extra field value is the flag 1" for a legacy text-valued extra-field column on PostgreSQL.
 */
#[Exclude]
final class ExtraFieldFlagSql
{
    /**
     * @param string $column a plain or qualified column name written by the developer (never user input)
     */
    public static function isOne(Connection $connection, string $column): string
    {
        return $column." = '1'";
    }
}
