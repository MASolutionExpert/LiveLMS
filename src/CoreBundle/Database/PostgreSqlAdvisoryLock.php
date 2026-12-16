<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Database;

use Doctrine\DBAL\Connection;

use const SORT_STRING;

/** Session-scoped PostgreSQL advisory locks for cross-request coordination. */
final class PostgreSqlAdvisoryLock
{
    /**
     * @var list<string>
     */
    private array $acquired = [];

    public function __construct(
        private readonly Connection $connection
    ) {}

    public function acquire(string $key, int $timeoutSeconds = 0): bool
    {
        if (\in_array($key, $this->acquired, true)) {
            return true;
        }

        $deadline = microtime(true) + max(0, $timeoutSeconds);
        while (true) {
            $result = $this->connection->fetchOne(
                'SELECT pg_try_advisory_lock(hashtextextended(?, 0))',
                [$key]
            );
            if (true === $result || 't' === $result || 1 === $result || '1' === $result) {
                $this->acquired[] = $key;

                return true;
            }
            if (microtime(true) >= $deadline) {
                return false;
            }
            usleep(100000);
        }
    }

    /**
     * @param list<string> $keys
     */
    public function acquireMany(array $keys): bool
    {
        $keys = array_values(array_unique($keys));
        sort($keys, SORT_STRING);

        foreach ($keys as $key) {
            if (!$this->acquire($key)) {
                $this->releaseAll();

                return false;
            }
        }

        return true;
    }

    public function release(string $key): void
    {
        if (!\in_array($key, $this->acquired, true)) {
            return;
        }

        $this->connection->fetchOne(
            'SELECT pg_advisory_unlock(hashtextextended(?, 0))',
            [$key]
        );
        $this->acquired = array_values(array_filter($this->acquired, static fn (string $held): bool => $held !== $key));
    }

    public function releaseAll(): void
    {
        foreach (array_reverse($this->acquired) as $key) {
            $this->release($key);
        }
    }
}
