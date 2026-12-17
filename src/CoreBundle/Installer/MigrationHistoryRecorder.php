<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Installer;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Version\Direction;
use Doctrine\Migrations\Version\ExecutionResult;
use Doctrine\Migrations\Version\Version;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/** Records the verified current PostgreSQL schema baseline before forward migrations are applied. */
final class MigrationHistoryRecorder
{
    private const BASELINE_VERSION = 'LiveLMS\CoreBundle\Migrations\Schema\V310\Version20261216000000';

    /**
     * @var list<string>
     */
    private const BASELINE_TABLES = ['user', 'course', 'resource_node', 'access_url', 'settings', 'permission', 'role'];

    public function __construct(
        #[Autowire(service: 'doctrine.migrations.dependency_factory')]
        private readonly DependencyFactory $dependencyFactory
    ) {}

    public function isEmpty(): bool
    {
        return 0 === $this->countExecuted();
    }

    public function countExecuted(): int
    {
        try {
            return \count($this->dependencyFactory->getMetadataStorage()->getExecutedMigrations()->getItems());
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return array{pending: int, gaps: int, unavailable: int}
     */
    public function inspectHistory(): array
    {
        $report = ['pending' => 0, 'gaps' => 0, 'unavailable' => 0];

        try {
            $executed = $this->dependencyFactory->getMetadataStorage()->getExecutedMigrations();
            $missing = [];
            $lastExecuted = -1;
            $position = 0;

            foreach ($this->dependencyFactory->getMigrationPlanCalculator()->getMigrations()->getItems() as $migration) {
                if ($executed->hasMigration($migration->getVersion())) {
                    $lastExecuted = $position;
                } else {
                    $missing[] = $position;
                }
                ++$position;
            }

            foreach ($missing as $missingPosition) {
                ++$report[$missingPosition < $lastExecuted ? 'gaps' : 'pending'];
            }

            $report['unavailable'] = \count(
                $this->dependencyFactory->getMigrationStatusCalculator()->getExecutedUnavailableMigrations()->getItems()
            );
        } catch (Throwable) {
            // The migration metadata table has not been initialized yet.
        }

        return $report;
    }

    /**
     * Number of baseline markers that can safely be recorded for the current schema.
     */
    public function countRecordable(): int
    {
        if (!$this->isEmpty() || !$this->hasBaselineSchema()) {
            return 0;
        }

        try {
            $this->baselineVersion();

            return 1;
        } catch (LogicException) {
            return 0;
        }
    }

    /**
     * Number of migrations that will remain pending after recording the baseline.
     */
    public function countPendingAfterRecording(): int
    {
        $total = \count($this->dependencyFactory->getMigrationRepository()->getMigrations()->getItems());

        return max(0, $total - ($this->isEmpty() ? $this->countRecordable() : $this->countExecuted()));
    }

    /**
     * Records exactly the baseline marker; all forward PostgreSQL migrations remain pending.
     */
    public function record(): int
    {
        if (!$this->isEmpty()) {
            throw new MigrationHistoryAlreadyRecordedException('The migration history already holds executed migrations. It must not be rewritten.');
        }
        if (!$this->hasBaselineSchema()) {
            throw new LogicException('The current PostgreSQL schema does not match the ORM baseline and cannot be recorded.');
        }

        $storage = $this->dependencyFactory->getMetadataStorage();
        $storage->ensureInitialized();
        $version = $this->baselineVersion();
        if ($storage->getExecutedMigrations()->hasMigration($version)) {
            return 0;
        }

        try {
            $storage->complete(new ExecutionResult($version, Direction::UP));

            return 1;
        } catch (UniqueConstraintViolationException) {
            return 0;
        }
    }

    private function hasBaselineSchema(): bool
    {
        try {
            // DBAL quotes PostgreSQL reserved identifiers such as "user".
            $names = $this->dependencyFactory->getConnection()->createSchemaManager()->listTableNames();
            $tables = array_map(static fn (string $name): string => trim($name, '"'), $names);

            return [] === array_diff(self::BASELINE_TABLES, $tables);
        } catch (Throwable) {
            return false;
        }
    }

    private function baselineVersion(): Version
    {
        foreach ($this->dependencyFactory->getMigrationRepository()->getMigrations()->getItems() as $migration) {
            if (self::BASELINE_VERSION === (string) $migration->getVersion()) {
                return $migration->getVersion();
            }
        }

        throw new LogicException('The PostgreSQL ORM baseline migration is not registered.');
    }
}
