<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Helpers;

use DateTimeInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use InvalidArgumentException;
use Throwable;

/**
 * PostgreSQL-native insert-if-absent helper backed by INSERT ... ON CONFLICT DO NOTHING.
 *
 * The caller names the columns that identify an existing row. A bound existence check
 * handles tables without a matching unique constraint; ON CONFLICT handles concurrent
 * inserts atomically wherever a unique constraint exists. A savepoint protects the
 * caller's transaction from unrelated database errors.
 */
final class InsertIfAbsentHelper
{
    /**
     * @param array<string, mixed> $values        column => value
     * @param list<string>         $uniqueColumns columns (keys of $values) covered by a unique constraint
     *
     * @return bool true when inserted, false when the specified unique key already exists
     */
    public static function insert(Connection $connection, string $table, array $values, array $uniqueColumns): bool
    {
        if ([] === $values || [] === $uniqueColumns) {
            throw new InvalidArgumentException('insert() needs values and unique columns.');
        }

        foreach ([$table, ...array_keys($values), ...$uniqueColumns] as $identifier) {
            if (1 !== preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', (string) $identifier)) {
                throw new InvalidArgumentException('Invalid SQL identifier given to insert().');
            }
        }
        foreach ($uniqueColumns as $column) {
            if (!\array_key_exists($column, $values)) {
                throw new InvalidArgumentException('Unique column "'.$column.'" is not part of the values.');
            }
        }

        $hasNullKey = false;
        foreach ($uniqueColumns as $column) {
            if (null === $values[$column]) {
                $hasNullKey = true;

                break;
            }
        }

        if (!$hasNullKey) {
            $select = $connection->createQueryBuilder()
                ->select('1')
                ->from($connection->quoteIdentifier($table))
                ->setMaxResults(1)
            ;
            foreach ($uniqueColumns as $index => $column) {
                $select->andWhere($connection->quoteIdentifier($column).' = :u'.$index)
                    ->setParameter('u'.$index, self::normalize($values[$column]), self::type($values[$column]))
                ;
            }
            if (false !== $select->executeQuery()->fetchOne()) {
                return false;
            }
        }

        $columns = array_keys($values);
        $parameters = [];
        $types = [];
        $placeholders = [];
        foreach ($values as $index => $value) {
            $name = 'v'.$index;
            $placeholders[] = ':'.$name;
            $parameters[$name] = self::normalize($value);
            $types[$name] = self::type($value);
        }

        $quotedColumns = array_map($connection->quoteIdentifier(...), $columns);
        $sql = \sprintf(
            'INSERT INTO %s (%s) VALUES (%s) ON CONFLICT DO NOTHING',
            $connection->quoteIdentifier($table),
            implode(', ', $quotedColumns),
            implode(', ', $placeholders),
        );

        $savepoint = null;

        try {
            if ($connection->isTransactionActive()) {
                $savepoint = 'livelms_insert_if_absent';
                $connection->createSavepoint($savepoint);
            }

            $inserted = $connection->executeStatement($sql, $parameters, $types) > 0;

            if (null !== $savepoint) {
                $connection->releaseSavepoint($savepoint);
            }

            return $inserted;
        } catch (Throwable $exception) {
            if (null !== $savepoint) {
                try {
                    $connection->rollbackSavepoint($savepoint);
                } catch (Throwable) {
                }
            }

            throw $exception;
        }
    }

    private static function normalize(mixed $value): mixed
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
    }

    private static function type(mixed $value): int
    {
        return match (true) {
            null === $value => ParameterType::NULL,
            \is_int($value) => ParameterType::INTEGER,
            \is_bool($value) => ParameterType::BOOLEAN,
            default => ParameterType::STRING,
        };
    }
}
