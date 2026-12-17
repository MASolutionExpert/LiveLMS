<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Installer;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Metadata\AvailableMigration;
use Doctrine\Migrations\Metadata\AvailableMigrationsSet;
use Doctrine\Migrations\Metadata\ExecutedMigrationsList;
use Doctrine\Migrations\Metadata\Storage\MetadataStorage;
use Doctrine\Migrations\MigrationsRepository;
use Doctrine\Migrations\Version\ExecutionResult;
use Doctrine\Migrations\Version\Version;
use LiveLMS\CoreBundle\Installer\MigrationHistoryAlreadyRecordedException;
use LiveLMS\CoreBundle\Installer\MigrationHistoryRecorder;
use LogicException;
use PHPUnit\Framework\TestCase;

final class MigrationHistoryRecorderTest extends TestCase
{
    private const BASELINE = 'LiveLMS\CoreBundle\Migrations\Schema\V310\Version20261216000000';

    public function testCurrentPostgreSqlSchemaCanRecordExactlyOneBaseline(): void
    {
        [$recorder, $storage] = $this->recorder(true);

        self::assertTrue($recorder->isEmpty());
        self::assertSame(1, $recorder->countRecordable());
        self::assertSame(0, $recorder->countPendingAfterRecording());
        self::assertSame(1, $recorder->record());
        self::assertSame(1, $storage->completed);
        self::assertSame(1, $recorder->countExecuted());
    }

    public function testIncompleteSchemaCannotBeRecordedAsCurrentBaseline(): void
    {
        [$recorder] = $this->recorder(false);

        self::assertSame(0, $recorder->countRecordable());
        $this->expectException(LogicException::class);
        $recorder->record();
    }

    public function testExistingMigrationHistoryCannotBeRewritten(): void
    {
        [$recorder] = $this->recorder(true, true);

        $this->expectException(MigrationHistoryAlreadyRecordedException::class);
        $recorder->record();
    }

    /**
     * @return array{MigrationHistoryRecorder, object}
     */
    private function recorder(bool $completeSchema, bool $alreadyExecuted = false): array
    {
        $connection = $this->createStub(Connection::class);
        $schemaManager = $this->createStub(AbstractSchemaManager::class);
        $tables = ['course', 'resource_node', 'access_url', 'settings', 'permission', 'role'];
        if ($completeSchema) {
            $tables[] = '"user"';
        }
        $schemaManager->method('listTableNames')->willReturn($tables);
        $connection->method('createSchemaManager')->willReturn($schemaManager);

        $version = new Version(self::BASELINE);
        $migration = new class extends AbstractMigration {
            public function __construct() {}

            public function up(Schema $schema): void {}
        };
        $repository = new class($version, $migration) implements MigrationsRepository {
            public function __construct(
                private readonly Version $version,
                private readonly AbstractMigration $migration,
            ) {}

            public function hasMigration(string $version): bool
            {
                return $version === (string) $this->version;
            }

            public function getMigration(Version $version): AvailableMigration
            {
                return new AvailableMigration($version, $this->migration);
            }

            public function getMigrations(): AvailableMigrationsSet
            {
                return new AvailableMigrationsSet([new AvailableMigration($this->version, $this->migration)]);
            }
        };
        $storage = new class($version, $alreadyExecuted) implements MetadataStorage {
            public int $completed = 0;
            private bool $executed;

            public function __construct(
                private readonly Version $version,
                bool $executed,
            ) {
                $this->executed = $executed;
            }

            public function ensureInitialized(): void {}

            public function getExecutedMigrations(): ExecutedMigrationsList
            {
                return new ExecutedMigrationsList($this->executed ? [new ExecutionResult($this->version)] : []);
            }

            public function complete(ExecutionResult $result): void
            {
                ++$this->completed;
                $this->executed = true;
            }

            public function reset(): void
            {
                $this->executed = false;
            }
        };

        $factory = $this->createStub(DependencyFactory::class);
        $factory->method('getConnection')->willReturn($connection);
        $factory->method('getMetadataStorage')->willReturn($storage);
        $factory->method('getMigrationRepository')->willReturn($repository);

        return [new MigrationHistoryRecorder($factory), $storage];
    }
}
