<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\CoreBundle\Service\Reporting;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * SQL expression builder for the date and aggregation expressions used by reports on PostgreSQL.
 *
 * Only fixed, developer-controlled column names may be passed (a plain or qualified identifier, or a
 * COALESCE of two of them): the result is meant to be spliced into a DBAL QueryBuilder expression.
 * Not a service: it is built from the active PostgreSQL connection.
 */
#[Exclude]
final readonly class ReportSqlDialect
{
    private const IDENTIFIER = '[a-zA-Z_][a-zA-Z0-9_.]*';

    private const FORMAT = '~\A(?:%[YmdHw]|[-: /])+\z~D';

    public function __construct(
        private PostgreSQLPlatform $platform,
    ) {}

    public static function fromConnection(Connection $connection): self
    {
        $platform = $connection->getDatabasePlatform();
        if (!$platform instanceof PostgreSQLPlatform) {
            throw new LogicException('Reporting queries require PostgreSQL.');
        }

        return new self($platform);
    }

    /**
     * Formats a date column. Supported format tokens: %Y %m %d %H %w (0 = Sunday), separators "-", ":", " " and "/".
     */
    public function dateFormat(string $column, string $format): string
    {
        $this->assertColumn($column);
        if (1 !== preg_match(self::FORMAT, $format)) {
            throw new InvalidArgumentException('Unsupported date format.');
        }
        if (str_contains($format, '%w')) {
            if ('%w' !== $format) {
                throw new InvalidArgumentException('The weekday token cannot be combined with other tokens.');
            }

            return "CAST(EXTRACT(DOW FROM $column) AS TEXT)";
        }
        $pattern = strtr($format, ['%Y' => 'YYYY', '%m' => 'MM', '%d' => 'DD', '%H' => 'HH24']);

        return "TO_CHAR($column, '$pattern')";
    }

    public function secondsBetween(string $fromColumn, string $toColumn): string
    {
        $this->assertColumn($fromColumn);
        $this->assertColumn($toColumn);

        return "CAST(TRUNC(EXTRACT(EPOCH FROM ($toColumn - $fromColumn))) AS BIGINT)";
    }

    public function clamp(string $expression, int $min, int $max): string
    {
        return "LEAST(GREATEST($expression, $min), $max)";
    }

    public function greatest(string $first, string $second): string
    {
        $this->assertColumn($first);
        $this->assertColumn($second);

        return "CASE WHEN $first IS NULL OR $second IS NULL THEN NULL ELSE GREATEST($first, $second) END";
    }

    public function concatWords(string $first, string $second): string
    {
        $this->assertColumn($first);
        $this->assertColumn($second);

        return "CONCAT_WS(' ', $first, $second)";
    }

    public function fromUnixTime(string $column): string
    {
        $this->assertColumn($column);

        return "CAST(TO_TIMESTAMP($column) AS TIMESTAMP)";
    }

    public function groupConcatDistinct(string $column): string
    {
        $this->assertColumn($column);

        return "STRING_AGG(DISTINCT CAST($column AS TEXT), ', ' ORDER BY CAST($column AS TEXT))";
    }

    private function assertColumn(string $column): void
    {
        $identifier = self::IDENTIFIER;
        if (1 !== preg_match('~\A(?:'.$identifier.'|COALESCE\('.$identifier.',\s*'.$identifier.'\))\z~D', $column)) {
            throw new InvalidArgumentException('Unexpected SQL column expression.');
        }
    }

}